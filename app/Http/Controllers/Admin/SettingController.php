<?php
/*
Copyright © Magd Almuntaser, OneXGen Technology. All rights reserved.
Project: MPWA Whatsapp Gateway | Multi Device
Licensed under the CC BY-NC-ND 4.0 License.
For details, visit https://creativecommons.org/licenses/by-nc-nd/4.0/.
*/

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpClient\HttpClient;
use TomCan\AcmeClient\AcmeClient;
use TomCan\AcmeClient\Objects\Account;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    public function __construct()
    {
        $this->middleware('admin')->except(
            'activate_license',
            'install',
            'test_database_connection',
            'acmeChallenge'
        );
    }
	
    public function index()
    {
		$getHost = $this->getDomain(env('WA_URL_SERVER'));
		$host = preg_replace('/^www\\./i', '', (string) $getHost->host);
        $port = env('PORT_NODE');
		$allEnv = $this->getAllEnv();

		//$isConnected = $this->checkPort($host, $port);
		//$protocolMatch = $this->checkServerProtocol(env('WA_URL_SERVER'));
		
        return view('theme::pages.admin.settings', compact('host', 'port', 'allEnv'));
    }
	
	public function setRegistration(\Illuminate\Http\Request $request)
	{
		$enabled = $request->has('registration') ? 'true' : 'false';
		setEnv('REGISTERATION', $enabled);
		return back()->with('alert', [
			'type' => $enabled === 'true' ? 'success' : 'warning',
			'msg' => $enabled === 'true' ? __('Registration enabled.') : __('Registration disabled.')
		]);
	}
	
	public function cronJob()
    {
		$cron_path = $this->findCurlPath();
        return view('theme::pages.admin.cronjob', compact('cron_path'));
    }
	
	private function findCurlPath() {
		$commonPaths = [
			'/usr/bin/curl',
			'/bin/curl',
			'/usr/local/bin/curl',
			'/opt/local/bin/curl',
			'/sbin/curl',
			'/usr/sbin/curl',
			'/usr/local/sbin/curl',
			'/snap/bin/curl',
			'/opt/bin/curl',
			'/usr/lib/curl',
			'/var/lib/curl',
			'/etc/alternatives/curl',
			'/opt/curl/bin/curl',
			'/usr/local/curl/bin/curl',
			'/usr/local/opt/curl/bin/curl',
			'/usr/local/bin/curl/bin/curl',
			'/opt/homebrew/bin/curl',
			'/mnt/c/Windows/System32/curl.exe',
			'/opt/cpanel/ea-php82/root/usr/bin/curl',
			'/opt/cpanel/ea-php83/root/usr/bin/curl',
			'/opt/cpanel/ea-php84/root/usr/bin/curl',
			'/opt/alt/php82/usr/bin/curl',
			'/opt/alt/php83/usr/bin/curl',
			'/opt/alt/php84/usr/bin/curl',
			'/usr/local/cpanel/3rdparty/bin/curl',
			'C:\\xampp\\php\\curl.exe',
			'C:\\xampp\\curl\\curl.exe',
			'C:\\Windows\\System32\\curl.exe',
			'C:\\Windows\\curl.exe',
			'C:\\Program Files\\Git\\mingw64\\bin\\curl.exe',
			'C:\\Program Files\\cURL\\bin\\curl.exe',
			'C:\\Program Files\\cURL\\curl.exe',
			'C:\\Program Files (x86)\\curl\\bin\\curl.exe',
			'C:\\Program Files (x86)\\cURL\\curl.exe',
			'C:\\Tools\\curl\\curl.exe',
			'C:\\ProgramData\\chocolatey\\bin\\curl.exe',
			'C:\\cygwin64\\bin\\curl.exe',
			'C:\\MSYS2\\usr\\bin\\curl.exe',
		];

		foreach ($commonPaths as $path) {
			if (@file_exists($path) && @is_executable($path)) {
				return $path;
			}
		}

		return 'curl';
	}
	
	private function getDomain($url) {
		$parsedUrl = parse_url($url);

		$host = $parsedUrl['host'] ?? '';
		$port = $parsedUrl['port'] ?? null;

		return (object)[
			'host' => $host,
			'port' => $port,
		];
	}
	
	public function setEnvAll(Request $request)
	{
		$protected = ['APP_KEY', 'APP_INSTALLED'];
		foreach ($request->except(['_token', '_method']) as $key => $value) {
			if (!is_string($key) || !is_scalar($value) || in_array($key, $protected, true) || str_starts_with($key, 'DB_') || !preg_match('/^[A-Z][A-Z0-9_]*$/', $key)) {
				continue;
			}
			setEnv($key, (string) $value);
		}

		return back()->with('alert', ['type' => 'success', 'msg' => __('Environment variables updated successfully.')]);
	}
    
    public function generateSslCertificate(Request $request)
    {
		$request->validate([
			'domain' => ['required', 'string', 'max:253'],
			'email' => ['required', 'email'],
		]);

		$domain = $this->normalizeDomain($request->input('domain'));
		$email = $request->input('email');

		if (!preg_match('/^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/i', $domain)) {
			return back()->with('alert', ['type' => 'danger', 'msg' => __('Please enter a valid domain name.')]);
		}

		$written = [];
		try {
			$acmeClient = new AcmeClient(HttpClient::create(), 'https://acme-v02.api.letsencrypt.org/directory');
			$account = new Account($email, null, null);
			$acmeClient->getAccount($account);

			$order = $acmeClient->createOrder([$domain]);
			$authorizations = $acmeClient->authorize($order);

			$challenges = [];
			foreach ($authorizations as $authorization) {
				foreach ($authorization->getChallenges() as $challenge) {
					if ($challenge->getType() !== 'http-01') {
						continue;
					}
					$challenges[] = $challenge;
					$token = $challenge->getToken();
					foreach ([public_path('.well-known/acme-challenge'), base_path('.well-known/acme-challenge')] as $directory) {
						try {
							if (!File::isDirectory($directory)) {
								File::makeDirectory($directory, 0755, true);
							}
							File::put($directory . '/' . $token, $challenge->getValue());
							$written[] = $directory . '/' . $token;
						} catch (\Throwable $e) {
							Log::notice('SSL challenge write skipped: ' . $e->getMessage());
						}
					}
					Storage::put('acme-challenge/' . $token, $challenge->getValue());
					$written[] = 'storage:acme-challenge/' . $token;
				}
			}

			if (!$challenges) {
				return back()->with('alert', ['type' => 'danger', 'msg' => __('Failed to generate SSL certificate.')]);
			}

			$token = $challenges[0]->getToken();
			$reachable = false;
			try {
				$probe = Http::timeout(10)->withoutVerifying()->withOptions(['allow_redirects' => true])->get('http://' . $domain . '/.well-known/acme-challenge/' . $token);
				$reachable = $probe->successful() && trim($probe->body()) === trim($challenges[0]->getValue());
			} catch (\Throwable $e) {
				Log::notice('SSL self-check failed: ' . $e->getMessage());
			}

			if (!$reachable) {
				return back()->with('alert', ['type' => 'danger', 'msg' => __('The domain :domain is not reachable over HTTP on port 80 and pointing to this server. Check the DNS record (without www), the firewall and any proxy such as Cloudflare, then try again.', ['domain' => $domain])]);
			}

			if (!$acmeClient->validate($authorizations, $challenges, 15, 2)) {
				return back()->with('alert', ['type' => 'danger', 'msg' => __('Failed to generate SSL certificate.')]);
			}

			$cert = $acmeClient->finalize($order);
			File::put(base_path('cert.pem'), $cert->getCertificate());
			File::put(base_path('key.pem'), $cert->getKey());
			File::put(base_path('csr.pem'), $cert->getCsr());

			setEnv('APP_URL', preg_replace('#^http://#i', 'https://', (string) env('APP_URL')));
			setEnv('WA_URL_SERVER', preg_replace('#^http://#i', 'https://', (string) env('WA_URL_SERVER')));

			return back()->with('alert', ['type' => 'success', 'msg' => __('SSL certificate generated successfully, please restart NodeJS')]);
		} catch (\Throwable $e) {
			Log::warning('SSL generation failed: ' . $e->getMessage());
			return back()->with('alert', ['type' => 'danger', 'msg' => __('Failed to generate SSL certificate.') . ' ' . \Illuminate\Support\Str::limit($e->getMessage(), 180)]);
		} finally {
			foreach ($written as $path) {
				if (str_starts_with($path, 'storage:')) {
					Storage::delete(substr($path, 8));
				} else {
					@File::delete($path);
				}
			}
		}
    }

	public function acmeChallenge(string $token)
	{
		abort_unless(preg_match('/^[A-Za-z0-9_-]{20,128}$/', $token), 404);
		$path = 'acme-challenge/' . $token;
		abort_unless(Storage::exists($path), 404);
		return response(Storage::get($path), 200, ['Content-Type' => 'text/plain']);
	}

	private function normalizeDomain(string $value): string
	{
		$value = strtolower(trim($value));
		$value = preg_replace('#^[a-z][a-z0-9+.-]*://#', '', $value);
		$value = explode('/', $value)[0];
		$value = explode(':', $value)[0];
		$value = rtrim($value, '.');
		return preg_replace('/^www\./', '', $value);
	}
	
    public function setServer(Request $request)
    {
        $request->validate([
            'typeServer' => ['required'],
            'portnode' => ['required'],
            'urlnode' => ['required_if:typeServer,other', 'nullable', 'url'],
        ]);
        $urlnode =
            $request->typeServer === 'other'
            ? $request->urlnode . ':' . $request->portnode
            : ($request->typeServer === 'hosting'
                ? url('/')
                : 'http://localhost:' . $request->portnode);
        setEnv('TYPE_SERVER', $request->typeServer);
        setEnv('PORT_NODE', $request->portnode);
        setEnv('WA_URL_SERVER', $urlnode);
        return back()->with('alert', [
            'type' => 'success',
            'msg' => __('Success Update configuration!'),
        ]);
    }

    public function activate_license(Request $request)
    {
        $push = "Magd Almuntaser";
		return json_decode($push);
    }

    private function appIsInstalled(): bool
    {
        return filter_var(env('APP_INSTALLED', false), FILTER_VALIDATE_BOOLEAN);
    }

    public function install(Request $request, \App\Services\Installer $installer)
    {
        if ($this->appIsInstalled()) {
            return $request->expectsJson()
                ? response()->json(['error' => true, 'status' => __('The application is already installed.')], 403)
                : redirect()->route('login');
        }

        if ($request->isMethod('get')) {
            return view('theme::install', ['requirements' => $installer->requirements()]);
        }

        $data = $request->validate([
            'database.host' => ['required', 'string', 'max:190'],
            'database.port' => ['nullable', 'integer', 'between:1,65535'],
            'database.database' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_$-]+$/'],
            'database.username' => ['required', 'string', 'max:190'],
            'database.password' => ['nullable', 'string', 'max:190'],
            'admin.username' => ['required', 'string', 'min:4', 'max:60'],
            'admin.email' => ['required', 'email', 'max:190'],
            'admin.password' => ['required', 'string', 'min:8', 'max:190'],
            'typeServer' => ['required', 'in:localhost,hosting,other'],
            'portnode' => ['required', 'integer', 'between:1,65535'],
            'urlnode' => ['nullable', 'required_if:typeServer,other', 'url'],
        ]);

        $fail = fn (string $message, int $status = 422) => $request->expectsJson()
            ? response()->json(['error' => true, 'status' => $message], $status)
            : back()->withInput($request->except(['database.password', 'admin.password']))->with('alert', ['type' => 'danger', 'msg' => $message]);

        if (!$installer->requirements()['ok']) {
            return $fail(__('Some server requirements are not met'));
        }

        try {
            $installer->connect($data['database'], true);
        } catch (\Throwable $e) {
            return $fail(__('Connection failed') . ': ' . \Illuminate\Support\Str::limit($e->getMessage(), 160));
        }

        try {
            $installer->useDatabase($data['database']);
            $installer->migrate();

            if ($installer->hasUsers()) {
                return $fail(__('This database already contains data. Please use an empty database.'));
            }

            $installer->createAdmin($data['admin']);
            $installer->seedPlans();
            $installer->writeEnvironment(
                $data['database'],
                [
                    'type' => $data['typeServer'],
                    'port' => (int) $data['portnode'],
                    'url' => $installer->serverUrl($data['typeServer'], (int) $data['portnode'], $data['urlnode'] ?? null, $request->getSchemeAndHttpHost()),
                ],
                $request->getSchemeAndHttpHost()
            );
            Artisan::call('optimize:clear');
        } catch (\Throwable $e) {
            Log::error('Installation failed: ' . $e->getMessage());
            return $fail(__('Installation failed') . ': ' . \Illuminate\Support\Str::limit($e->getMessage(), 200), 500);
        }

        $redirect = route('login');

        return $request->expectsJson()
            ? response()->json(['error' => false, 'redirect' => $redirect])
            : redirect($redirect)->with('alert', ['type' => 'success', 'msg' => __('Installation completed. You can sign in now.')]);
    }

    public function test_database_connection(Request $request, \App\Services\Installer $installer)
    {
        abort_if($this->appIsInstalled(), 404);

        $database = (array) $request->input('database', []);
        $validator = Validator::make(['database' => $database], [
            'database.host' => ['required', 'string', 'max:190'],
            'database.port' => ['nullable', 'integer', 'between:1,65535'],
            'database.database' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_$-]+$/'],
            'database.username' => ['required', 'string', 'max:190'],
            'database.password' => ['nullable', 'string', 'max:190'],
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => true, 'status' => $validator->errors()->first()]);
        }

        try {
            $installer->connect($database, false);
            return response()->json(['error' => false, 'status' => 'Success']);
        } catch (\PDOException $e) {
            if ((int) $e->getCode() === 1049) {
                return response()->json(['error' => false, 'status' => 'Success', 'created' => true]);
            }
            return response()->json(['error' => true, 'status' => __('Connection failed') . ': ' . \Illuminate\Support\Str::limit($e->getMessage(), 140)]);
        } catch (\Throwable $e) {
            return response()->json(['error' => true, 'status' => __('Connection failed')]);
        }
    }
	
	private function getAllEnv()
    {
		$values = [];
		$path = base_path('.env');
		if (!is_file($path)) {
			return $values;
		}

		foreach (preg_split('/\r\n|\n|\r/', (string) file_get_contents($path)) as $line) {
			$line = trim($line);
			if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
				continue;
			}
			[$key, $value] = explode('=', $line, 2);
			$key = trim($key);
			if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $key)) {
				continue;
			}
			$values[$key] = trim(trim($value), '"\'');
		}

		return $values;
	}
}
?>