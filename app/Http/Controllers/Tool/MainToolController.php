<?php

namespace App\Http\Controllers\Tool;

use App\Http\Controllers\Controller;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Request as Psr7Request;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
class MainToolController extends Controller
{
    public function getServicesV2(Request $request)
    {
        try {
            $domain = $request->query('domain');
            $key = $request->query('key');

            if (!$domain) {
                return response()->json([
                    'error' => 'Vui lòng điền đầy đủ thông tin',
                ], 400);
            }

            $data = [
                'key' => $key,
                'action' => 'services',
            ];

            $response = Http::post($domain, $data);
            if ($response->successful()) {
                return response()->json($response->json());
            } else {
                return response()->json([
                    'success' => false,
                    'status' => $response->status(),
                    'message' => $response->body(),
                ], $response->status());
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
    public function GetUID(Request $request)
    {
        $link = trim((string) $request->link);

        $path = $request->path;

        if (empty($link)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Link không được để trống'
            ]);
        }
        if ($path) {
            if (strpos($path, 'facebook') !== false && strpos($link, 'facebook') !== false) {
                $load = $this->getUIDFacebook($link);
                if ((isset($load['status']) && (int) $load['status'] === 200 && !empty($load['data']['id'])) ||
                    (isset($load['code']) && (int) $load['code'] === 200 && !empty($load['id']))) {
                    return response()->json([
                        'status' => 'success',
                        'message' => 'Lấy UID thành công',
                        'data' => [
                            'uid' => $load['data']['id'] ?? $load['id'],
                            'name' => $load['data']['name'] ?? null,
                            'avatar' => $load['data']['avatar'] ?? null
                        ]
                    ]);
                } else {
                    return response()->json([
                        'status' => 'error',
                        'message' => $load['message'] ?? 'Không thể lấy UID từ link này'
                    ]);
                }
            }

            if (strpos($path, 'tiktok') !== false && strpos($link, 'vt.tiktok.com') !== false) {
                $result = $this->getUIDFromShortedLinkTiktok($link);
                if (isset($result) && $result['status'] == true) {
                    return response()->json([
                        'status' => 'success',
                        'message' => 'Cập nhật link thành công',
                        'data' => [
                            'uid' => $result['msg']
                        ]
                    ]);
                } else {
                    return response()->json([
                        'status' => 'error',
                        'message' => $result['msg'] ?? 'Không thể lấy UID từ link này'
                    ]);
                }
            }

            if (strpos($path, 'tiktok') !== false && strpos($link, 'tiktok') !== false) {
                $uid = $this->getUIDTiktok($link);
                if (isset($uid)) {
                    return response()->json([
                        'status' => 'success',
                        'message' => 'Lấy UID thành công',
                        'data' => [
                            'uid' => $uid
                        ]
                    ]);
                } else {
                    return response()->json([
                        'status' => 'error',
                        'message' => $load['message'] ?? 'Không thể lấy UID từ link này'
                    ]);
                }
            }

            if (strpos($path, 'instagram') !== false && strpos($link, 'instagram') !== false) {
                $uid = $this->getUIDInstagram($link);
                if (isset($uid)) {
                    return response()->json([
                        'status' => 'success',
                        'message' => 'Lấy UID thành công',
                        'data' => [
                            'uid' => $uid
                        ]
                    ]);
                } else {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Không thể lấy UID từ link này'
                    ]);
                }
            }

            return response()->json([
                'status' => 'error',
                'message' => 'Không hỗ trợ link này'
            ]);
        } else {
            if (strpos($link, 'facebook.com') !== false) {
                $load = $this->getUIDFacebook($link);
                if ((isset($load['status']) && (int) $load['status'] === 200 && !empty($load['data']['id'])) ||
                    (isset($load['code']) && (int) $load['code'] === 200 && !empty($load['id']))) {
                    return response()->json([
                        'status' => 'success',
                        'message' => 'Lấy UID thành công',
                        'data' => [
                            'uid' => $load['data']['id'] ?? $load['id'],
                            'name' => $load['data']['name'] ?? null,
                            'avatar' => $load['data']['avatar'] ?? null
                        ]
                    ]);
                } else {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Không thể lấy UID từ link này'
                    ]);
                }
            }

            if (strpos($link, 'tiktok.com') !== false) {
                $uid = $this->getUIDTiktok($link);
                if (isset($uid)) {
                    return response()->json([
                        'status' => 'success',
                        'message' => 'Lấy UID thành công',
                        'data' => [
                            'uid' => $uid
                        ]
                    ]);
                } else {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Không thể lấy UID từ link này'
                    ]);
                }
            }

            if (strpos($link, 'instagram.com') !== false) {
                $uid = $this->getUIDInstagram($link);
                if (isset($uid)) {
                    return response()->json([
                        'status' => 'success',
                        'message' => 'Lấy UID thành công',
                        'data' => [
                            'uid' => $uid
                        ]
                    ]);
                } else {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Không thể lấy UID từ link này'
                    ]);
                }
            }


            return response()->json([
                'status' => 'error',
                'message' => 'Không hỗ trợ link này'
            ]);
        }
    }

    public function getUIDFromShortedLinkTiktok($link)
    {
        // https://vt.tiktok.com/ZS6DR42aH/

        $client = new Client();
        $headers = [
            'Content-Type' => 'application/x-www-form-urlencoded'
        ];
        $options = [
            'form_params' => [
                'token' => env("HACKLIKE17_API_TOKEN"),
                'link' => $link
            ]
        ];
        $request = new Psr7Request('POST', 'https://hacklike17.com/api/get-tiktok-info', $headers);
        $res = $client->sendAsync($request, $options)->wait();
        // echo $res->getBody();
        return json_decode($res->getBody(), true);
    }

    public function getUIDTiktok($link)
    {
        // link:video https://www.tiktok.com/@mymyvietsub1/video/7425233834779741448
        // username: https://www.tiktok.com/@useremptyed


        // match video
        if (strpos($link, 'video') !== false) {
            $pattern = '/video\/([0-9]+)/';
            preg_match($pattern, $link, $matches);
            if (isset($matches[1])) {
                return $matches[1];
            }
        }

        // match username
        if (strpos($link, '@') !== false) {
            // lấy cả các dấu chấm
            $pattern = '/@(.*)/';
            preg_match($pattern, $link, $matches);
            if (isset($matches[1])) {
                return $matches[1];
            }
        }

        return null;
    }

    public function getUIDInstagram($link)
    {
        // link: https://www.instagram.com/p/Ca1J9JYJ9Zb/
        // link: https://www.instagram.com/reel/Ca1J9JYJ9Zb/
        // link: https://www.instagram.com/tv/Ca1J9JYJ9Zb/
        // link: https://www.instagram.com/stories/username/2714712342342342342/
        // link: https://www.instagram.com/username/

        // match video
        if (strpos($link, 'p') !== false) {
            $pattern = '/p\/([a-zA-Z0-9_]+)/';
            preg_match($pattern, $link, $matches);
            if (isset($matches[1])) {
                return $matches[1];
            }
        }

        // match video
        if (strpos($link, 'reel') !== false) {
            $pattern = '/reel\/([a-zA-Z0-9_]+)/';
            preg_match($pattern, $link, $matches);
            if (isset($matches[1])) {
                return $matches[1];
            }
        }

        // match video
        if (strpos($link, 'tv') !== false) {
            $pattern = '/tv\/([a-zA-Z0-9_]+)/';
            preg_match($pattern, $link, $matches);
            if (isset($matches[1])) {
                return $matches[1];
            }
        }

        // match video
        if (strpos($link, 'stories') !== false) {
            $pattern = '/stories\/([a-zA-Z0-9_]+)\/([0-9]+)/';
            preg_match($pattern, $link, $matches);
            if (isset($matches[1])) {
                return $matches[1];
            }
        }

        // match username
        if (strpos($link, 'instagram.com') !== false) {
            $pattern = '/instagram.com\/([a-zA-Z0-9_]+)/';
            preg_match($pattern, $link, $matches);
            if (isset($matches[1])) {
                return $matches[1];
            }
        }
    }

    public function getUIDFacebook($link)
    {
        $link = trim((string) $link);

        // 1. Nếu là dạng chuỗi số UID thuần (ví dụ: 1000123456789)
        if (preg_match('/^[0-9]{4,25}$/', $link)) {
            return [
                'status' => 200,
                'code' => 200,
                'id' => $link,
                'data' => ['id' => $link]
            ];
        }

        // 2. Match các mẫu URL có chứa sẵn ID số (profile, comment, post, video, reel, photo, group...)
        $patterns = [
            '/(?:id=|profile\.php\?id=)([0-9]+)/',
            '/comment_id=([0-9]+)/',
            '/videos\/([0-9]+)/',
            '/reel\/([0-9]+)/',
            '/posts\/([0-9]+)/',
            '/story_fbid=([0-9]+)/',
            '/fbid=([0-9]+)/',
            '/groups\/([0-9]+)/',
            '/permalink\/([0-9]+)/',
            '/photos\/[^\/]+\/([0-9]+)/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $link, $matches)) {
                if (!empty($matches[1])) {
                    return [
                        'status' => 200,
                        'code' => 200,
                        'id' => $matches[1],
                        'data' => ['id' => $matches[1]]
                    ];
                }
            }
        }

        $client = new Client([
            'verify' => false,
            'timeout' => 6,
            'connect_timeout' => 4,
            'http_errors' => false,
        ]);

        // 3. Tra cứu UID qua lookup-id.com
        try {
            $lookupRes = $client->post('https://lookup-id.com/', [
                'headers' => [
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                    'Origin' => 'https://lookup-id.com',
                    'Referer' => 'https://lookup-id.com/',
                ],
                'form_params' => [
                    'fburl' => $link,
                    'check' => 'Lookup',
                ],
            ]);

            $html = (string) $lookupRes->getBody();
            if (preg_match('/<span id="code">([0-9]+)<\/span>/i', $html, $matches)) {
                if (!empty($matches[1])) {
                    return [
                        'status' => 200,
                        'code' => 200,
                        'id' => $matches[1],
                        'message' => 'Lấy UID thành công',
                        'data' => [
                            'id' => $matches[1],
                            'name' => null,
                            'avatar' => null,
                        ],
                    ];
                }
            }
        } catch (\Throwable $e) {
            // bỏ qua lỗi để thử tiếp phương thức khác
        }

        // 4. Dự phòng: Thử gọi toolfree.online nếu máy chủ họ hoạt động trở lại
        try {
            $res = $client->post('https://toolfree.online/api/facebook-id', [
                'headers' => [
                    'accept' => '*/*',
                    'content-type' => 'application/json',
                    'origin' => 'https://toolfree.online',
                    'referer' => 'https://toolfree.online/',
                    'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
                ],
                'json' => ['link' => $link],
            ]);

            $result = json_decode((string) $res->getBody(), true);
            if (($result['success'] ?? false) && !empty($result['id'])) {
                $avatarUrl = null;
                try {
                    $avatarResponse = $client->post('https://toolfree.online/api/facebook-avatar', [
                        'headers' => [
                            'accept' => '*/*',
                            'content-type' => 'application/json',
                            'origin' => 'https://toolfree.online',
                            'referer' => 'https://toolfree.online/',
                            'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
                        ],
                        'json' => ['uid' => $result['id']],
                    ]);
                    $avatarResult = json_decode((string) $avatarResponse->getBody(), true);
                    $avatarUrl = $avatarResult['avatarUrl'] ?? null;
                } catch (\Throwable $e) {}

                return [
                    'status' => 200,
                    'code' => 200,
                    'message' => 'Lấy UID thành công',
                    'id' => $result['id'],
                    'data' => [
                        'id' => $result['id'],
                        'name' => $result['name'] ?? null,
                        'avatar' => $avatarUrl,
                    ],
                ];
            }
        } catch (\Throwable $e) {
            // Không làm sập hệ thống khi API bên ngoài lỗi TLS/SSL
        }

        // 5. Dự phòng: Thử cào meta tags trực tiếp từ link Facebook
        try {
            $fbRes = $client->get($link, [
                'headers' => [
                    'User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 14_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/14.0 Mobile/15E148 Safari/604.1',
                    'Accept-Language' => 'vi,en;q=0.9',
                ],
            ]);
            $fbHtml = (string) $fbRes->getBody();

            $metaPatterns = [
                '/fb:\/\/profile\/([0-9]+)/i',
                '/fb:\/\/page\/([0-9]+)/i',
                '/entity_id=([0-9]+)/i',
                '/content="fb:\/\/user\?id=([0-9]+)"/i',
                '/"userID":"([0-9]+)"/i',
                '/"user_id":"([0-9]+)"/i',
            ];

            foreach ($metaPatterns as $p) {
                if (preg_match($p, $fbHtml, $m)) {
                    if (!empty($m[1])) {
                        return [
                            'status' => 200,
                            'code' => 200,
                            'id' => $m[1],
                            'message' => 'Lấy UID thành công',
                            'data' => [
                                'id' => $m[1],
                            ],
                        ];
                    }
                }
            }
        } catch (\Throwable $e) {}

        return [
            'status' => 'error',
            'code' => 404,
            'message' => 'Không thể tự động nhận diện UID từ liên kết này. Vui lòng nhập link trực tiếp dạng ID hoặc số UID!',
        ];
    }
}
