<?php
/**
 * Toscana Story · accesso alla pagina riservata dei numeri (php/numeri.php).
 *
 * C'è una password sola, uguale per tutti. La prima volta, e ogni volta che la si dimentica, si sceglie da un link
 * mandato a ciao@toscanastory.com: così entra solo chi legge quella posta, e nel codice (che è pubblico) non c'è niente da nascondere.
 * Chi entra resta dentro sei mesi grazie a un cookie firmato. Lo riceve solo chi mette la password, mai chi visita il sito,
 * e finché c'è le sue visite non vengono contate (php/visite.php).
 */
declare(strict_types=1);

require_once __DIR__ . '/counter.php';

final class Access
{
    public const MAIL = 'ciao@toscanastory.com';
    public const MIN_LENGTH = 10;                   // caratteri della password

    private const PAGE = 'https://www.toscanastory.com/php/numeri.php';
    private const FILE = 'visite-accesso';          // App_Data/visite-accesso.json
    private const COOKIE = 'numeri';
    private const STAY = 180 * 86400;               // sei mesi, che ripartono ogni volta che si apre la pagina
    private const LINK_LIFE = 3600;                 // il link nella mail vale un'ora
    private const MAX_LINKS = 5;                    // mail al giorno, per non riempire la casella se qualcuno preme a ripetizione
    private const MAX_WRONG = 20;                   // password sbagliate in un'ora: poi per un po' si entra solo con il link

    // ---------- Entrare e uscire ----------

    /** Vero se questo dispositivo è già entrato con la password. */
    public static function isIn(): bool
    {
        $cookie = $_COOKIE[self::COOKIE] ?? '';
        if (!is_string($cookie) || preg_match('~^(\d{10})\.([0-9a-f]{64})$~', $cookie, $part) !== 1 || (int)$part[1] < time()) {
            return false;
        }
        $key = self::data()['key'] ?? '';
        return $key !== '' && hash_equals(self::sign($part[1], $key), $part[2]);
    }

    /** Controlla la password e, se è giusta, fa entrare. */
    public static function enter(string $password): bool
    {
        if (self::isBlocked()) {
            return false;
        }
        if (password_verify($password, self::data()['password'] ?? '')) {
            self::stay();
            return true;
        }
        Counter::update(self::FILE, static fn (array $data): array => ['wrong' => [...self::recent($data['wrong'] ?? [], 3600), time()]] + $data);
        sleep(1); // chi prova password a caso va lento
        return false;
    }

    /** Vero se nell'ultima ora ci sono state troppe password sbagliate: qualcuno sta provando a indovinarla. */
    public static function isBlocked(): bool
    {
        return count(self::recent(self::data()['wrong'] ?? [], 3600)) >= self::MAX_WRONG;
    }

    /** Fa ripartire i sei mesi di accesso su questo dispositivo. */
    public static function stay(): void
    {
        $end = (string)(time() + self::STAY);
        self::cookie($end . '.' . self::sign($end, self::data()['key'] ?? ''), (int)$end);
    }

    public static function leave(): void
    {
        self::cookie('', 1);
    }

    // ---------- Scegliere la password ----------

    /** Manda a ciao@ il link per scegliere la password. Risponde 'sent', 'wait' (troppe richieste) o 'error'. */
    public static function sendLink(): string
    {
        $code = bin2hex(random_bytes(20));
        $tooMany = false;
        $saved = Counter::update(self::FILE, static function (array $data) use ($code, &$tooMany): array {
            $sent = self::recent($data['sent'] ?? [], 86400);
            $tooMany = count($sent) >= self::MAX_LINKS || ($sent && max($sent) > time() - 60);
            if (!$tooMany) {
                // Del codice si tiene solo l'impronta: chi leggesse il file non potrebbe usarlo
                $data['link'] = ['code' => hash('sha256', $code), 'end' => time() + self::LINK_LIFE];
                $data['sent'] = [...$sent, time()];
            }
            return $data;
        });
        if (!$saved || $tooMany) {
            return $tooMany ? 'wait' : 'error';
        }
        $body = implode(PHP_EOL, [ // PHP_EOL: a capo del sistema, perché su Windows la posta vuole \r\n
            'Ciao,',
            '',
            'per vedere i numeri del sito toscanastory.com apri questo link e scegli la password:',
            '',
            self::PAGE . '?link=' . $code,
            '',
            "Il link vale un'ora. Se non l'hai chiesto tu ignora questa mail: non cambia niente.",
            '',
        ]);
        $headers = implode("\r\n", [
            'From: Toscana Story <' . self::MAIL . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
        ]);
        return mail(self::MAIL, 'Numeri del sito: scegli la password', $body, $headers, '-f' . self::MAIL) ? 'sent' : 'error';
    }

    /** Vero se il codice del link è quello dell'ultima mail e non è scaduto. */
    public static function isLinkValid(string $code): bool
    {
        $link = self::data()['link'] ?? null;
        return is_array($link) && $link['end'] > time() && hash_equals($link['code'], hash('sha256', $code));
    }

    /** Salva la password nuova e fa entrare. Il link non vale più, e chi era dentro con la vecchia password esce. */
    public static function choose(string $code, string $password): bool
    {
        if (!self::isLinkValid($code) || mb_strlen($password) < self::MIN_LENGTH) {
            return false;
        }
        $saved = Counter::update(self::FILE, static function (array $data) use ($password): array {
            unset($data['link'], $data['wrong']);
            $data['password'] = password_hash($password, PASSWORD_DEFAULT);
            $data['key'] = bin2hex(random_bytes(32));
            return $data;
        });
        if ($saved) {
            self::stay();
        }
        return $saved;
    }

    // ---------- Parti interne ----------

    private static function data(): array
    {
        return Counter::read(self::FILE) ?? [];
    }

    /** Di un elenco di orari tiene solo quelli degli ultimi $seconds secondi. */
    private static function recent(array $times, int $seconds): array
    {
        return array_values(array_filter($times, static fn (int $time): bool => $time > time() - $seconds));
    }

    private static function sign(string $end, string $key): string
    {
        return hash_hmac('sha256', $end, $key);
    }

    /** Il cookie vale solo per le pagine dentro php/: con le altre pagine del sito non parte mai. */
    private static function cookie(string $value, int $expires): void
    {
        setcookie(self::COOKIE, $value, [
            'expires' => $expires,
            'path' => '/php/',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}
