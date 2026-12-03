<?php

namespace App\Http\Controllers;

use App\Models\Institute;
use App\Models\Organization;
use App\Models\User;
use App\Utils\FuncValidation;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    use FuncValidation;
//    /**
//     * Create a new controller instance.
//     *
//     */
//    public function __construct()
//    {
//
//    }


    /**
     * Redirect the user to the Facebook authentication page.
     *
     * @return Response
     */
    public function redirectToProvider(Request $request)
    {
        /**
         * Use this if you want to do the redirect portion from your Lumen App.  You can also do this portion from your frontend app... for example you
         * could be using https://github.com/sahat/satellizer in angular for the redirect portion, and then have it CALLBACK to your lumen app.
         * In other words, this "redirectToProvider" method is optional on the backend (you can do it from your frontend)
         */
        // return Socialite::driver('google')->stateless()->redirect();
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $request->access_token
        ])->get('https://www.googleapis.com/oauth2/v1/userinfo?alt=json')->json();
        return $response;
    }

    /**
     * Obtain the user information from Facebook.
     *
     * @return JsonResponse
     */
    public function handleProviderCallback()
    {
        // this user we get back is not our user model, but a special user object that has all the information we need
        $user = null;
        $providerUser = Socialite::driver('google')->stateless()->user();

        $user = User::where('google_id', $providerUser->getId())->first();

        // we have successfully authenticated via facebook at this point and can use the provider user to log us in.

        // for example we might do something like... Check if a user exists with the email and if so, log them in.
        // $user = User::query()->firstOrNew(['email' => $providerUser->getEmail()]);

        // maybe we can set all the values on our user model if it is new... right now we only have name
        // but you could set other things like avatar or gender
        // if (!$user->exists) {
        //     $user->google_id = $providerUser->getId();
        //     $user->name = $providerUser->getName();
        //     $user = $user->save(); // just because I want it to return the user id in my example
        // }


        /**
         * At this point we done.  You can use whatever you are using for authentication here...
         * for example you might do something like this if you were using JWT
         *
         */
        // $token = JWTAuth::fromUser($user);
        // return new JsonResponse([
        //     'user' => $user,
        //     'token' => $token
        // ]);

        // since I'm not actually using JWT or something in this demo, then I'll just return the user, and the provider user:

        return new JsonResponse(
            [
                'user' => $user,
                'provider_user' => $providerUser
            ]
        );
    }

    public function create(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'google_id' => 'required',
            'kd_status'  => 'required',
            'no_induk' => '',
            'nama' => 'required',
            'email' => 'required',
            'no_hp' => 'required',
            'kd_institusi' => '',
            'nama_institusi' => '',
            'nama_perguruan_tinggi' => '',
            'kd_fakultas' => '',
            'nama_fakultas' => '',
            'kd_program_studi' => '',
            'nama_program_studi' => '',
        ];

        $error = $this->validation($request->all(), $rules);

        if($error != null) {
            return response()->json([
                'status' => 400,
                'info' => $error,
            ], 400);
        }

        try {
            if (isset($requestData['nama_fakultas'])) {
                if ($requestData['kd_fakultas'] == $requestData['nama_fakultas']) {
                    $requestData['kd_fakultas'] = '';
                }
            }
            if (isset($requestData['nama_program_studi'])) {
                if ($requestData['kd_program_studi'] == $requestData['nama_program_studi']) {
                    $requestData['kd_program_studi'] = '';
                }
            }
            // if (isset($requestData['kd_fakultas'])) {
            //     $org = Organization::where('kd_organisasi', $requestData['kd_fakultas'])->where('flag_aktif', 1)->first();
            //     $requestData['nama_fakultas'] = $org->nama_organisasi;
            // }
            // if (isset($requestData['kd_program_studi'])) {
            //     $org = Organization::where('kd_organisasi', $requestData['kd_program_studi'])->where('flag_aktif', 1)->first();
            //     $requestData['nama_program_studi'] = $org->nama_organisasi;
            // }
            // if (isset($requestData['kd_institusi'])) {
            //     $ins = Institute::where('kd_institusi', $requestData['kd_institusi'])->where('flag_aktif', 1)->first();
            //     $requestData['nama_institusi'] = $ins->institusi;
            // }
            if ($requestData['kd_status'] == '5') {
                $requestData['id_role'] = 0;
                $requestData['id_status_verifikasi'] = 3;
            }
            User::insert($requestData);

            return response()->json([
                'status' => 201,
                'data' => $request->all(),
                'info' => 'Data user berhasil disimpan'
            ], 201);

        }catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function self(Request $request)
    {
        try {
            $user = null;
            $response = Http::withHeaders([
                'Authorization' => $request->header('Authorization')
            ])->get('https://www.googleapis.com/oauth2/v1/userinfo?alt=json')->json();

            if (!isset($response['error'])) {
                $where[] = ['google_id', $response['id']];
                $user = User::with(['role', 'admin' => ['lab']])->where($where)->where('flag_delete', 0)->first();
            }

            return response()->json([
                'status' => 200,
                'data' => $user,
                'info' => 'Berhasil get data user self'
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function show(Request $request)
    {
        try {
            $where = [];
            if (isset($request['google_id'])) {
                $where[] = ['google_id', $request['google_id']];
            }
            if (isset($request['uuid'])) {
                $where[] = ['uuid', $request['uuid']];
            }

            if (count($where) == 0) {
                $user = null;
            } else {
                $user = User::where($where)->where('flag_delete', 0)->first();
            }

            return response()->json([
                'status' => 200,
                'data' => $user,
                'info' => 'Berhasil get data user'
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }
}
