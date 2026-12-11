import Link from 'next/link';
import { requestPasswordReset } from '../(auth)/actions';

export default async function ForgotPasswordPage({searchParams}:{searchParams:Promise<{error?:string;message?:string}>}) {
 const p=await searchParams;
 return <section className="card auth-card">
  <p className="eyebrow">ACCOUNT RECOVERY</p>
  <h1>Reset your password</h1>
  <p className="muted">Enter the email address connected to your Loxada Books account. We’ll send you a link to choose a new password.</p>
  {p.error&&<p className="alert">{p.error}</p>}
  {p.message&&<p className="notice">{p.message}</p>}
  <form action={requestPasswordReset}>
   <label>Email<input type="email" name="email" required autoComplete="email"/></label>
   <button className="button">Send reset link</button>
  </form>
  <p><Link href="/login">Back to log in</Link></p>
 </section>;
}
