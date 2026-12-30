<?php
/**
 * Toscana Story · contatore delle visite.
 *
 * Tiene soltanto dei totali, in un file per ogni mese (App_Data/visite-AAAA-MM.json):
 * quante visite ogni giorno e, per tutto il mese, da quale Paese, con che dispositivo, da quale sito,
 * in che lingua e quali contatti sono stati toccati.
 * Non salva mai indirizzi IP, orari, nomi del browser o codici che possano riconoscere una persona.
 *
 * Chi lo usa: php/visite.php (conta), php/send.php (richieste inviate), php/numeri.php (mostra i numeri),
 * php/access.php (per il file con la password).
 */
declare(strict_types=1);

final class Counter
{
    /** Su Aruba Windows il PHP può scrivere solo in poche cartelle. App_Data è una di queste, e dal browser non si apre. */
    private const DIR = __DIR__ . '/../App_Data/';

    /** Siti di provenienza diversi che si tengono in un mese: gli altri finiscono insieme in "altri siti". */
    private const MAX_SOURCES = 60;

    /** Siti e app conosciuti: nome da mostrare => come si riconosce il loro indirizzo. Conta il primo che corrisponde. */
    private const SOURCES = [
        'Gemini'     => '~^gemini\.google\.com$~',
        'Gmail'      => '~^(mail\.google\.com|com\.google\.android\.gm)$~',
        'Google'     => '~(^|\.)google\.[a-z]{2,3}(\.[a-z]{2})?$|^com\.google\.android\.googlequicksearchbox$~',
        'Bing'       => '~(^|\.)bing\.com$~',
        'Yahoo'      => '~(^|\.)yahoo\.[a-z]{2,3}(\.[a-z]{2})?$~',
        'DuckDuckGo' => '~(^|\.)duckduckgo\.com$~',
        'Naver'      => '~(^|\.)naver\.com$~',
        'Daum'       => '~(^|\.)daum\.net$~',
        'Instagram'  => '~(^|\.)instagram\.com$|^com\.instagram\.android$~',
        'Facebook'   => '~(^|\.)(facebook\.com|fb\.com|fb\.me)$|^com\.facebook\.katana$~',
        'LinkedIn'   => '~(^|\.)(linkedin\.com|lnkd\.in)$|^com\.linkedin\.android$~',
        'WhatsApp'   => '~(^|\.)(whatsapp\.com|wa\.me)$|^com\.whatsapp$~',
        'KakaoTalk'  => '~(^|\.)kakao\.com$|^com\.kakao\.talk$~',
        'YouTube'    => '~(^|\.)(youtube\.com|youtu\.be)$~',
        'Pinterest'  => '~(^|\.)(pinterest\.[a-z.]{2,6}|pin\.it)$~',
        'TikTok'     => '~(^|\.)tiktok\.com$~',
        'X'          => '~(^|\.)(x\.com|twitter\.com|t\.co)$~',
        'ChatGPT'    => '~(^|\.)(chatgpt\.com|openai\.com)$~',
        'Claude'     => '~(^|\.)claude\.ai$~',
        'Perplexity' => '~(^|\.)perplexity\.ai$~',
    ];

    /** App che aprono il sito al loro interno, spesso senza dire da dove arriva la persona. */
    private const APPS = [
        'Instagram' => '~Instagram~',
        'Facebook'  => '~FBA[NV]/|FB_IAB~',
        'LinkedIn'  => '~LinkedInApp~',
        'KakaoTalk' => '~KAKAOTALK~',
        'Naver'     => '~NAVER\(~',
        'TikTok'    => '~BytedanceWebview|musical_ly|TikTok~',
    ];

    /** Nomi vecchi di alcuni fusi orari: i browser li mandano ancora, il PHP non sa più di che Paese sono. */
    private const OLD_ZONES = [
        'Africa/Asmera' => 'ER', 'America/Buenos_Aires' => 'AR', 'America/Catamarca' => 'AR', 'America/Coral_Harbour' => 'CA',
        'America/Cordoba' => 'AR', 'America/Godthab' => 'GL', 'America/Indianapolis' => 'US', 'America/Jujuy' => 'AR',
        'America/Louisville' => 'US', 'America/Mendoza' => 'AR', 'Asia/Calcutta' => 'IN', 'Asia/Katmandu' => 'NP',
        'Asia/Rangoon' => 'MM', 'Asia/Saigon' => 'VN', 'Atlantic/Faeroe' => 'FO', 'Europe/Kiev' => 'UA',
        'Pacific/Enderbury' => 'KI', 'Pacific/Ponape' => 'FM', 'Pacific/Truk' => 'FM',
    ];

    // ---------- Contare ----------

    /**
     * Aggiunge 1 a ogni voce del mese in corso, per esempio ['country' => 'IT', 'language' => 'it'].
     * Con $visit aggiunge 1 anche alle visite di oggi.
     */
    public static function add(array $entries, bool $visit = false): bool
    {
        $day = self::now()->format('Y-m-d');
        return self::update('visite-' . substr($day, 0, 7), static function (array $month) use ($entries, $visit, $day): array {
            if ($visit) {
                $month['days'][$day] = ($month['days'][$day] ?? 0) + 1;
            }
            foreach ($entries as $group => $name) {
                if ($group === 'source' && !isset($month[$group][$name]) && count($month[$group] ?? []) >= self::MAX_SOURCES) {
                    $name = 'other';
                }
                $month[$group][$name] = ($month[$group][$name] ?? 0) + 1;
            }
            return $month;
        });
    }

    /** Sposta 1 da una voce a un'altra dello stesso gruppo: serve quando chi visita cambia lingua. */
    public static function move(string $group, string $from, string $to): bool
    {
        return self::update('visite-' . self::now()->format('Y-m'), static function (array $month) use ($group, $from, $to): array {
            if (($month[$group][$from] ?? 0) > 0) {
                $month[$group][$from]--;
                $month[$group][$to] = ($month[$group][$to] ?? 0) + 1;
            }
            return $month;
        });
    }

    /** Robot, anteprime dei link e programmi automatici: non sono visite. (Cubot è una marca di telefoni.) */
    public static function isBot(string $userAgent): bool
    {
        return $userAgent === '' || preg_match(
            '~(?<!cu)bot|crawl|spider|slurp|preview|headless|lighthouse|monitor|google(other|-)|externalhit|-user/|curl|wget|python|okhttp|java/~i',
            $userAgent
        ) === 1;
    }

    /** Paese (codice di due lettere) dal fuso orario del browser. È approssimativo, ma così non serve l'indirizzo IP. */
    public static function country(string $timezone): string
    {
        if (isset(self::OLD_ZONES[$timezone])) {
            return self::OLD_ZONES[$timezone];
        }
        if (preg_match('~^[A-Za-z_]+(/[A-Za-z0-9_+-]+){1,2}$~', $timezone) !== 1) {
            return 'unknown';
        }
        try {
            $place = (new DateTimeZone($timezone))->getLocation();
        } catch (Throwable) {
            return 'unknown';
        }
        $code = is_array($place) ? (string)($place['country_code'] ?? '') : '';
        return preg_match('~^[A-Z]{2}$~', $code) === 1 ? $code : 'unknown';
    }

    /** Nome del sito da cui arriva la persona. 'direct' = il browser non lo dice. */
    public static function source(string $host, string $userAgent): string
    {
        $host = strtolower(trim($host));
        $isAddress = strlen($host) <= 60 && preg_match('~^([a-z0-9-]+\.)+([a-z]{2,}|xn--[a-z0-9-]+)$~', $host) === 1; // i numeri IP non valgono
        if (!$isAddress) {
            foreach (self::APPS as $name => $pattern) {
                if (preg_match($pattern, $userAgent) === 1) {
                    return $name;
                }
            }
            return 'direct';
        }
        foreach (self::SOURCES as $name => $pattern) {
            if (preg_match($pattern, $host) === 1) {
                return $name;
            }
        }
        return preg_replace('~^www\.~', '', $host);
    }

    // ---------- Leggere ----------

    /** Totali di un mese ('AAAA-MM'). */
    public static function month(string $month): array
    {
        return self::read('visite-' . $month) ?? [];
    }

    /** Primo giorno contato ('AAAA-MM-GG'), o null se non c'è ancora niente. */
    public static function firstDay(): ?string
    {
        $files = glob(self::DIR . 'visite-????-??.json') ?: [];
        sort($files);
        foreach ($files as $file) {
            $days = array_keys(self::month(substr(basename($file, '.json'), 7))['days'] ?? []);
            if ($days) {
                return min($days);
            }
        }
        return null;
    }

    /** Il giorno comincia a mezzanotte in Italia, qualunque sia l'ora del server. */
    public static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('Europe/Rome'));
    }

    // ---------- File ----------

    /** Vero se il PHP riesce a scrivere nella cartella dei dati. */
    public static function canWrite(): bool
    {
        $lock = @fopen(self::DIR . 'visite.lock', 'c');
        return $lock !== false && fclose($lock);
    }

    /** Contenuto di un file dei dati, null se non c'è ancora o se non si riesce a leggere. */
    public static function read(string $name): ?array
    {
        return self::locked(LOCK_SH, static fn (): ?array => self::load($name) ?: null);
    }

    /** Legge un file, lo cambia e lo riscrive. Se arrivano due visite insieme la seconda aspetta: nessuna si perde. */
    public static function update(string $name, callable $change): bool
    {
        return self::locked(LOCK_EX, static function () use ($name, $change): bool {
            $data = self::load($name);
            if ($data === false) {
                return false; // in questo momento il file non si apre: meglio perdere una visita che i totali
            }
            if ($data === null) {
                // Il file si apre ma è rovinato: si mette da parte, senza cancellarlo, e si ricomincia
                if (!@rename(self::path($name), self::path($name . '-rovinato-' . time()))) {
                    return false;
                }
                $data = [];
            }
            return self::save($name, $change($data));
        }) ?? false;
    }

    private static function path(string $name): string
    {
        return self::DIR . $name . '.json';
    }

    /** [] = il file non c'è ancora, false = non si apre, null = si apre ma il contenuto è rovinato. */
    private static function load(string $name): array|false|null
    {
        $file = self::path($name);
        if (!is_file($file)) {
            return [];
        }
        $text = @file_get_contents($file);
        if ($text === false) {
            return false;
        }
        $data = json_decode($text, true);
        return is_array($data) ? $data : null;
    }

    private static function save(string $name, array $data): bool
    {
        $file = self::path($name);
        $json = (string)json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        // Prima in un file provvisorio, che poi prende il posto di quello vero: se il server si ferma a metà i totali restano interi
        $draft = $file . '.tmp';
        if ($json === '' || @file_put_contents($draft, $json) !== strlen($json)) {
            @unlink($draft);
            return false;
        }
        if (@rename($draft, $file)) {
            return true;
        }
        // Windows può rifiutare lo scambio se in quel momento il file è in uso: si scrive direttamente
        $saved = @file_put_contents($file, $json) === strlen($json);
        @unlink($draft);
        return $saved;
    }

    /** Esegue $action tenendo il lucchetto dei dati. Se resta occupato per mezzo secondo, chi scrive rinuncia (null). */
    private static function locked(int $mode, callable $action): mixed
    {
        $lock = @fopen(self::DIR . 'visite.lock', 'c');
        if ($lock === false) {
            return $mode === LOCK_SH ? $action() : null;
        }
        try {
            for ($try = 0; !flock($lock, $mode | LOCK_NB, $busy); $try++) {
                if (!$busy || ($try >= 25 && $mode === LOCK_SH)) {
                    break; // il server non sa usare i lucchetti, oppure si deve solo leggere: si va avanti senza
                }
                if ($try >= 25) {
                    return null;
                }
                usleep(20000);
            }
            return $action();
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
