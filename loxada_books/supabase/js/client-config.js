// Browser client configuration. The publishable key is intended to be public.
// Load @supabase/supabase-js v2 before this file, then use window.supabase.createClient.
window.LOXADA_SUPABASE = {
  url: 'https://khkckboclmjchsaoldev.supabase.co',
  publishableKey: 'sb_publishable_pAh_WpQyiBl3AUwWmvUoZg_u5tl_9R'
};
window.loxadaSupabase = window.supabase.createClient(
  window.LOXADA_SUPABASE.url,
  window.LOXADA_SUPABASE.publishableKey
);
