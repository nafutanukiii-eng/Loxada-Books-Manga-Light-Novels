import Link from 'next/link';
import { updatePassword } from '../(auth)/actions';

export default async function UpdatePasswordPage({searchParams}:{searchParams:Promise<{error?:string}>}) {
 const p=await searchParams;
 return <section className="card auth-card">
  <p className="eyebrow">SECURE YOUR ACCOUNT</p>
  <h1>Create a new password</h1>
  <p>Choose a password with at least 8 characters, then confirm it below.</p>
  {p.error&&<p className="alert">{p.error}</p>}
  <form action={updatePassword}>
   <label>Create password<input type="password" name="password" required minLength={8} autoComplete="new-password" placeholder="Enter your new password"/></label>
   <label>Password confirmation<input type="password" name="confirm_password" required minLength={8} autoComplete="new-password" placeholder="Re-enter your new password"/></label>
   <button className="button">Save new password</button>
  </form>
  <p><Link href="/login">Back to log in</Link></p>
 </section>;
}
