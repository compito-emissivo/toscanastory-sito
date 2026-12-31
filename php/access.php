<?php
/**
 * Toscana Story · accesso alla pagina riservata dei numeri (php/numeri.php) e browser da non contare nelle visite.
 *
 * Per vederla servono due cose:
 * 1. l'indirizzo completo, che finisce con una chiave impossibile da indovinare (?chiave=…): senza, la pagina risponde
 *    "non trovata" come un indirizzo inventato;
 * 2. la password, una sola per tutti. La prima volta, e ogni volta che la si dimentica, si sceglie da un link mandato
 *    a ciao@toscanastory.com: così la decide solo chi legge quella posta.
 * Questo codice è pubblico, quindi la chiave non c'è: c'è solo la sua impronta, da cui non si può ricavare.
 *
 * La password si rimette una volta al mese, grazie a un cookie firmato.
 *
 * I titolari e chi lavora al sito non si contano: il loro browser ha un altro cookie, che arriva con la password
 * oppure aprendo php/non-contarmi.php. È uguale per tutti e dice solo "non contare", quindi non riconosce nessuno.
 * Chi visita il sito non riceve né l'uno né l'altro. Se cambia qualcosa qui, va aggiornata l'informativa privacy (tutte e due le lingue).
 */
declare(strict_types=1);

require_once __DIR__ . '/counter.php';

final class Access
{
    public const MAIL = 'ciao@toscanastory.com';
    public const MIN_LENGTH = 10;                   // caratteri della password

    /** Impronta SHA-256 della chiave che chiude l'indirizzo. Per cambiarla: README, "Numeri del sito". */
    private const URL_KEY_HASH = '5ad871926e745158f5f788a551e36078423e9f77d87ba49ccc5e7efe4eee542f';

    private const FOLDER = 'https://www.toscanastory.com/php/';
    private const FILE = 'visite-accesso';          // App_Data/visite-accesso.json
    private const COOKIE = 'numeri';
    private const STAY = 30 * 86400;                // un mese da quando si mette la password, poi si rimette
    private const OUT_COOKIE = 'nonconta';
    private const OUT_LIFE = 400 * 86400;           // il massimo che i browser accettano; riparte a ogni visita (php/visite.php)
    private const LINK_LIFE = 3600;                 // il link nella mail vale un'ora
    private const MAX_LINKS = 5;                    // mail al giorno, per non riempire la casella se qualcuno preme a ripetizione
    private const MAX_WRONG = 20;                   // password sbagliate in un'ora: poi per un po' si entra solo con il link

    // ---------- Indirizzo ----------

    /** Vero se la pagina è stata aperta con il suo indirizzo completo. */
    public static function hasUrlKey(): bool
    {
        return hash_equals(self::URL_KEY_HASH, hash('sha256', self::urlKey()));
    }

    /** Indirizzo della pagina con la chiave usata per aprirla, per esempio url(['mese' => '2027-03']). */
    public static function url(array $query = []): string
    {
        return 'numeri.php?' . http_build_query(['chiave' => self::urlKey()] + $query, '', '&');
    }

    private static function urlKey(): string
    {
        $key = $_GET['chiave'] ?? '';
        return is_string($key) ? $key : '';
    }

    // ---------- Entrare e uscire ----------

    /** Vero se in questo browser la password è stata messa da meno di un mese. */
    public static function isIn(): bool
    {
        $since = self::since();
        // Un minuto di margine in avanti: se i server di Aruba sono più d'uno, i loro orologi possono essere un po' diversi
        return $since !== null && $since < time() + 60 && $since > time() - self::STAY;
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

    public static function leave(): void
    {
        self::cookie(self::COOKIE, '', 1);
        self::exclude(); // «Esci» chiude la pagina dei numeri, ma le visite di questo browser restano fuori dal conteggio
    }

    // ---------- Browser da non contare ----------

    /** Vero se le visite di questo browser non si contano: ha aperto php/non-contarmi.php, o ci è stata messa la password. */
    public static function isExcluded(): bool
    {
        return isset($_COOKIE[self::OUT_COOKIE]) || self::since() !== null;
    }

    /** Da adesso le visite di questo browser non si contano. Se era già escluso, il tempo riparte da capo. */
    public static function exclude(): void
    {
        self::cookie(self::OUT_COOKIE, '1', time() + self::OUT_LIFE);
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
            'per scegliere la password dei numeri del sito toscanastory.com apri questo link:',
            '',
            self::FOLDER . self::url(['link' => $code]),
            '',
            "Il link vale un'ora. Se non l'hai chiesto tu ignora questa mail: non cambia niente.",
            '',
            "Questo invece è l'indirizzo della pagina, da tenere nei preferiti e da dare solo a chi vuoi:",
            '',
            self::FOLDER . self::url(),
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

    /** Fa entrare questo browser: il mese comincia adesso. */
    private static function stay(): void
    {
        $now = (string)time();
        self::cookie(self::COOKIE, $now . '.' . self::sign($now, self::data()['key'] ?? ''), time() + self::STAY);
        self::exclude();
    }

    /** Quando è stata messa la password in questo browser: null se mai, o se da allora è stata cambiata. */
    private static function since(): ?int
    {
        $cookie = $_COOKIE[self::COOKIE] ?? '';
        if (!is_string($cookie) || preg_match('~^(\d{10})\.([0-9a-f]{64})$~', $cookie, $part) !== 1) {
            return null;
        }
        $key = self::data()['key'] ?? '';
        return $key !== '' && hash_equals(self::sign($part[1], $key), $part[2]) ? (int)$part[1] : null;
    }

    private static function data(): array
    {
        return Counter::read(self::FILE) ?? [];
    }

    /** Di un elenco di orari tiene solo quelli degli ultimi $seconds secondi. */
    private static function recent(array $times, int $seconds): array
    {
        return array_values(array_filter($times, static fn (int $time): bool => $time > time() - $seconds));
    }

    private static function sign(string $time, string $key): string
    {
        return hash_hmac('sha256', $time, $key);
    }

    /** I cookie valgono solo per le pagine dentro php/: con le altre pagine del sito non partono mai. */
    private static function cookie(string $name, string $value, int $expires): void
    {
        setcookie($name, $value, [
            'expires' => $expires,
            'path' => '/php/',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}
