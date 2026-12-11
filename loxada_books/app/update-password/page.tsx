import Link from 'next/link';
import { updatePassword } from '../(auth)/actions';

export default async function UpdatePasswordPage({searchParams}:{searchParams:Promise<{error?:string}>}) {
 const p=await searchParams;
 return <section className="card auth-card">
  <p className="eyebrow">SECURE YOUR ACCOUNT</p>
  <h1>Choose a new password</h1>
  {p.error&&<p className="alert">{p.error}</p>}
  <form action={updatePassword}>
   <label>New password<input type="password" name="password" required minLength={8} autoComplete="new-password"/></label>
   <label>Confirm new password<input type="password" name="confirm_password" required minLength={8} autoComplete="new-password"/></label>
   <button className="button">Update password</button>
  </form>
  <p><Link href="/login">Back to log in</Link></p>
 </section>;
}
