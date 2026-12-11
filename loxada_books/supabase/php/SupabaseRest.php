<?php
/** Minimal PHP 8+ Supabase Auth / PostgREST / Storage client using cURL.
 * Uses the publishable key by default. Supply a user's access token for RLS-scoped requests.
 */
final class SupabaseRest
{
    private string $url;
    private string $key;
    private ?string $accessToken;

    public function __construct(array $config, ?string $accessToken = null)
    {
        $this->url = rtrim((string)($config['url'] ?? ''), '/');
        $this->key = (string)($config['publishable_key'] ?? '');
        $this->accessToken = $accessToken;
        if (!$this->url || !$this->key) throw new InvalidArgumentException('Supabase URL and publishable key are required.');
        if (!extension_loaded('curl')) throw new RuntimeException('PHP cURL extension is required.');
    }

    public function setAccessToken(?string $token): void { $this->accessToken = $token; }

    private function request(string $method, string $path, ?array $body = null, array $headers = []): array
    {
        $ch = curl_init($this->url . $path);
        $auth = $this->accessToken ?: $this->key;
        $base = ['apikey: '.$this->key, 'Authorization: Bearer '.$auth, 'Accept: application/json'];
        if ($body !== null) $base[] = 'Content-Type: application/json';
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => array_merge($base, $headers),
            CURLOPT_TIMEOUT => 30,
        ]);
        if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $raw = curl_exec($ch);
        if ($raw === false) { $err = curl_error($ch); curl_close($ch); throw new RuntimeException('Supabase request failed: '.$err); }
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE); curl_close($ch);
        $decoded = json_decode($raw, true);
        if ($status < 200 || $status >= 300) {
            $message = is_array($decoded) ? ($decoded['message'] ?? $decoded['msg'] ?? $decoded['error_description'] ?? $raw) : $raw;
            throw new RuntimeException('Supabase HTTP '.$status.': '.$message, $status);
        }
        return ['status'=>$status, 'data'=>$decoded ?? $raw];
    }

    /** Read rows. Filters use PostgREST syntax, e.g. ['status'=>'eq.active']. */
    public function select(string $table, array $query = [], string $select = '*'): array
    {
        $query = array_merge(['select'=>$select], $query);
        return $this->request('GET', '/rest/v1/'.rawurlencode($table).'?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986));
    }
    public function insert(string $table, array $row, bool $returnRepresentation = true): array
    {
        return $this->request('POST', '/rest/v1/'.rawurlencode($table), $row, ['Prefer: return=' . ($returnRepresentation ? 'representation' : 'minimal')]);
    }
    public function update(string $table, array $filters, array $values): array
    {
        return $this->request('PATCH', '/rest/v1/'.rawurlencode($table).'?'.http_build_query($filters, '', '&', PHP_QUERY_RFC3986), $values, ['Prefer: return=representation']);
    }
    public function delete(string $table, array $filters): array
    {
        return $this->request('DELETE', '/rest/v1/'.rawurlencode($table).'?'.http_build_query($filters, '', '&', PHP_QUERY_RFC3986));
    }
    public function signUp(string $email, string $password, array $metadata = []): array
    {
        return $this->request('POST', '/auth/v1/signup', ['email'=>$email, 'password'=>$password, 'data'=>$metadata]);
    }
    public function signIn(string $email, string $password): array
    {
        return $this->request('POST', '/auth/v1/token?grant_type=password', ['email'=>$email, 'password'=>$password]);
    }
    public function signOut(): array { return $this->request('POST', '/auth/v1/logout'); }
    public function upload(string $bucket, string $objectPath, string $localFile, string $contentType): array
    {
        if (!is_file($localFile)) throw new InvalidArgumentException('Upload source file not found.');
        $bytes = file_get_contents($localFile);
        $path = implode('/', array_map('rawurlencode', explode('/', trim($objectPath, '/'))));
        $ch = curl_init($this->url.'/storage/v1/object/'.rawurlencode($bucket).'/'.$path);
        curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST=>'POST', CURLOPT_RETURNTRANSFER=>true, CURLOPT_POSTFIELDS=>$bytes,
            CURLOPT_HTTPHEADER=>['apikey: '.$this->key, 'Authorization: Bearer '.($this->accessToken ?: $this->key), 'Content-Type: '.$contentType, 'x-upsert: true'], CURLOPT_TIMEOUT=>120]);
        $raw = curl_exec($ch); if ($raw === false) { $e=curl_error($ch); curl_close($ch); throw new RuntimeException($e); }
        $status=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE); curl_close($ch); $data=json_decode($raw,true);
        if($status<200||$status>=300) throw new RuntimeException('Supabase Storage HTTP '.$status.': '.$raw,$status);
        return ['status'=>$status,'data'=>$data ?? $raw];
    }
}
