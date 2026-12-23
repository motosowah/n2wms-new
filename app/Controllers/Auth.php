<?php

namespace App\Controllers;
use App\Models\UserModel;

class Auth extends BaseController
{
    public function login()
    {
        return view('auth/login');
    }

    public function doLogin()
    {
        // init sessions //
        $session = session();
        
        // get submitted user password //
        $username = $this->request->getPost('username');
        $password = $this->request->getPost('password');
        $model = new UserModel();
        $user_model = $model->get_user_cred($username);

        // $user = $model->where('username', $username)->first();
        // $user_model = $model->where('username', $username);
        // log_message('debug', print_r($user, TRUE));
        // log_message('debug', count($user));

        // check username //
        if(!$user_model){
            // invalid username //
            return redirect()->back()->with('error', 'User name not found!')->withInput();            
        }else{
            // verify password //
            if (password_verify($password, $user_model['password'])) {
                // login success - store user session //
                $session->set([
                    // 'user_id' => $user['id'],
                    'username' => $user_model['username'],
                    'isLoggedIn' => true
                ]);
                return redirect()->to('/dashboard');
            } else {
                // Login failed
                return redirect()->back()->with('error', 'Invalid credentials')->withInput();
            }
        }

        
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to('/login');
    }
}
