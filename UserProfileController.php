<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\JsonResponse;

class UserProfileController extends Controller
{
    public function fetchProfile(Request $request): JsonResponse
    {
        $data = $request->json()->all();

        if (!isset($data['provider']) || !in_array($data['provider'], ['google', 'facebook'])) {
            return response()->json(['error' => 'Invalid or missing provider'], 400);
        }

        if (empty($data['access_token'])) {
            return response()->json(['error' => 'Access token is required'], 400);
        }

        $profileData = [];

        switch ($data['provider']) {
            case 'google':
                $response = Http::withToken($data['access_token'])
                    ->get('https://www.googleapis.com/oauth2/v3/userinfo');

                if ($response->failed()) {
                    return response()->json(['error' => 'Failed to fetch data from Google'], 502);
                }

                $body = $response->json();
                
                // Simulate a reputation score field returned from Google
                $rawScore = $body['reputation'] ?? 80; // Out of 100
                
                $profileData = [
                    'id' => $body['sub'],
                    'email' => $body['email'] ?? null,
                    'name' => $body['name'] ?? null,
                    'provider' => 'google',
                    'score' => round($rawScore), // already 0-100
                ];
                break;

            case 'facebook':
                $response = Http::get('https://graph.facebook.com/me', [
                    'fields' => 'id,name,email,reputation',
                    'access_token' => $data['access_token'],
                ]);

                if ($response->failed()) {
                    return response()->json(['error' => 'Failed to fetch data from Facebook'], 502);
                }

                $body = $response->json();

                // Simulate a reputation score field returned from Facebook (out of 5)
                $rawScore = $body['reputation'] ?? 4.2;

                $profileData = [
                    'id' => $body['id'],
                    'email' => $body['email'] ?? null,
                    'name' => $body['name'] ?? null,
                    'provider' => 'facebook',
                    'score' => round($rawScore * 20), // Convert 0–5 to 0–100
                ];
                break;
        }

        return response()->json($profileData);
    }
}