<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,Password,Hash};
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate(['email'=>'required|email','password'=>'required|string']);
        if (!Auth::attempt($data, $request->boolean('remember'))) {
            return back()->withErrors(['email'=>'Email atau password salah.'])->withInput($request->only('email'));
        }
        $request->session()->regenerate();
        if ($request->user()->isAdmin()) {
            $request->session()->forget('url.intended');
            return redirect()->route('admin.dashboard');
        }
        return redirect()->intended(route('home'));
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name'=>'required|string|max:255','email'=>'required|email|max:255|unique:users,email',
            'phone'=>'nullable|string|max:20','password'=>'required|string|min:8|confirmed'
        ]);
        $user = User::create($data);
        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->intended(route('home'));
    }

    public function profile(Request $request)
    {
        return view('auth.profile',['user'=>$request->user()]);
    }

    public function updateProfile(Request $request)
    {
        $user=$request->user();
        $data=$request->validate(['name'=>'required|string|max:255','phone'=>'nullable|string|max:20',
            'email'=>['required','email','max:255',Rule::unique('users')->ignore($user->id)]]);
        if ($user->email !== $data['email']) {
            $user->email_verified_at=null;
        }
        $user->fill($data)->save();
        return back()->with('success','Profil berhasil diperbarui.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home');
    }

    public function forgot(Request $request)
    {
        $data = $request->validate(['email'=>'required|email']);
        Password::sendResetLink($data);
        return back()->with('success','Jika akun tersedia, tautan reset akan dikirim.');
    }

    public function reset(Request $request)
    {
        $data = $request->validate(['email'=>'required|email','token'=>'required','password'=>'required|min:8|confirmed']);
        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password'=>Hash::make($password),'remember_token'=>Str::random(60)])->save();
            event(new PasswordReset($user));
        });
        return $status === Password::PasswordReset
            ? redirect()->route('login')->with('success','Password berhasil diperbarui.')
            : back()->withErrors(['email'=>__($status)]);
    }
}
