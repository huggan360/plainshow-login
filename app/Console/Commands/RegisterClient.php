<?php

namespace App\Console\Commands;

use App\Models\OAuthClient;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Creates or updates the OAuth client for one PlainShow app. A new secret is
 * printed once; existing clients keep theirs unless --rotate is given.
 *
 * --public makes a native app client (RFC 8252): no secret, PKCE required (Passport
 * requires a code challenge from every client without a secret), and redirects may
 * use a private reverse-domain scheme such as se.plainshow.os:/oauth.
 */
class RegisterClient extends Command
{
    protected $signature = 'plainshow:client
        {extension : Extension id, for example core, blog, latex, web or cloud}
        {name : Name shown on the sign-in page}
        {redirect* : Allowed redirect URIs}
        {--logout= : Front-channel logout URI}
        {--rotate : Issue a new secret for an existing client}
        {--public : A native app client without a secret (PKCE only)}';

    protected $description = 'Register or update the sign-in client for a PlainShow app';

    public function handle(): int
    {
        $public = (bool) $this->option('public');
        foreach ($this->argument('redirect') as $uri) {
            $native = $public && self::isAppScheme($uri);
            if (! str_starts_with($uri, 'https://') && ! $native) {
                $this->error($public
                    ? "Redirect URIs must use HTTPS or a reverse-domain app scheme (com.example.app:/path): $uri"
                    : "Redirect URIs must use HTTPS: $uri");

                return self::FAILURE;
            }
        }

        $client = OAuthClient::where('extension_id', $this->argument('extension'))->first();
        $secret = null;
        if (! $client) {
            $client = new OAuthClient;
            $client->forceFill([
                'extension_id' => $this->argument('extension'),
                'personal_access_client' => false,
                'password_client' => false,
                'revoked' => false,
                'provider' => 'users',
            ]);
            $secret = $public ? null : Str::random(48);
        } elseif ($this->option('rotate') && ! $public) {
            $secret = Str::random(48);
        }
        if ($public) {
            $client->secret = null;
        }

        $client->forceFill([
            'name' => $this->argument('name'),
            'redirect' => implode(',', $this->argument('redirect')),
            'frontchannel_logout_uri' => $this->option('logout'),
        ]);
        if ($secret !== null) {
            $client->secret = $secret;
        }
        $client->save();

        $this->line('client_id='.$client->getKey());
        if ($secret !== null) {
            $this->line('client_secret='.$secret);
            $this->warn('Store the secret now. Only a hash is kept.');
        }

        return self::SUCCESS;
    }

    /** A private-use URI scheme for a native app (RFC 8252 7.1): reverse domain, one slash. */
    public static function isAppScheme(string $uri): bool
    {
        return preg_match('~^[a-z][a-z0-9+-]*(\.[a-z0-9+-]+)+:/[^/]~', $uri) === 1;
    }
}
