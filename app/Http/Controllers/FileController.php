<?php

namespace App\Http\Controllers;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\File;

class FileController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    public function show(Request $request) {
        try {
            $path = storage_path() . '/app/document/submission/' . $request->url;
            $mimeType = File::mimeType($path);
            $base64 = base64_encode(File::get($path));
            $file = "data:" . $mimeType . ";base64," . $base64;

            return response()->json([
                'status' => 200,
                'data' => $file,
                'info' => 'Berhasil get file'
            ], 200, [], JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT);
        } catch (Exception $e) {
            return response()->json([
                'status' => 200,
                'data' => null,
                'info' => 'File tidak ditemukan'
            ], 200);
        }
    }

    public function invoice(Request $request) {
        try {
            $path = storage_path() . '/app/document/invoice/' . $request->url;
            $mimeType = File::mimeType($path);
            $base64 = base64_encode(File::get($path));
            $file = "data:" . $mimeType . ";base64," . $base64;

            return response()->json([
                'status' => 200,
                'data' => $file,
                'info' => 'Berhasil get file'
            ], 200, [], JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT);
        } catch (Exception $e) {
            return response()->json([
                'status' => 200,
                'data' => null,
                'info' => 'File tidak ditemukan'
            ], 200);
        }
    }

    public function deposit(Request $request) {
        try {
            $path = storage_path() . '/app/document/return_deposit/' . $request->url;
            $mimeType = File::mimeType($path);
            $base64 = base64_encode(File::get($path));
            $file = "data:" . $mimeType . ";base64," . $base64;

            return response()->json([
                'status' => 200,
                'data' => $file,
                'info' => 'Berhasil get file'
            ], 200, [], JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT);
        } catch (Exception $e) {
            return response()->json([
                'status' => 200,
                'data' => null,
                'info' => 'File tidak ditemukan'
            ], 200);
        }
    }

    public function submissionTest(Request $request) {
        try {
            $path = storage_path() . '/app/document/submission-test/' . $request->url;
            $mimeType = File::mimeType($path);
            $base64 = base64_encode(File::get($path));
            $file = "data:" . $mimeType . ";base64," . $base64;

            return response()->json([
                'status' => 200,
                'data' => $file,
                'info' => 'Berhasil get file'
            ], 200, [], JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT);
        } catch (Exception $e) {
            return response()->json([
                'status' => 200,
                'data' => null,
                'info' => 'File tidak ditemukan'
            ], 200);
        }
    }
}
