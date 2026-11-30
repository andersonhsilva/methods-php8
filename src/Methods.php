<?php

namespace Andersonhsilva\MethodsPhp;

/**
 * Métodos PHP para uso diário: formatação de valores, máscaras, datas, validação de
 * CPF/CNPJ/e-mail, cores, imagens e valores por extenso.
 *
 * PROVISÓRIO — compatibilidade com PHP 8.0:
 * Esta versão (3.3.x) roda a partir do PHP 8.0 porque ainda há sistemas em produção
 * (Toovel: apb-patrimonial e lynks) rodando em PHP 8.0. Por isso o código evita
 * recursos do PHP 8.1+ (enum, readonly, never, new em inicializadores etc.).
 * Quando todos os sistemas estiverem em PHP 8.2 ou superior: subir "php" para "^8.2"
 * no composer.json, remover a chave "extra.compatibilidade-php" e revisar os trechos
 * marcados com "PROVISÓRIO (PHP 8.0)".
 *
 * Histórico de mudanças: CHANGELOG.md.
 */
class Methods
{
    // ----------- TRATAMENTO DE STRING -----------

    /**
     * Converte um valor monetário/numérico em texto para float.
     *
     * Remove símbolo de moeda, porcentagem, espaços e separadores. Entende o formato
     * brasileiro ("1.234,56") e também o decimal com ponto ("1234.56"). Ponto seguido de
     * grupos de exatamente 3 dígitos é tratado como separador de milhar ("1.500" = 1500).
     *
     * ```php
     * Methods::doubleBase('R$ 2.500,00'); // 2500.0
     * Methods::doubleBase('2500.50');     // 2500.5
     * Methods::doubleBase('1.500');       // 1500.0
     * Methods::doubleBase('R$ -10,90');   // -10.9
     * Methods::doubleBase('ABC');         // 0.0
     * Methods::doubleBase(null);          // null
     * ```
     *
     * @param string|null $value Valor em texto, ou null.
     * @return float|null O valor em float, ou null se a entrada for null.
     */
    public static function doubleBase(?string $value): ?float
    {
        if ($value === null) return null;

        $clean = preg_replace('/[^\d,.\-]/', '', $value);
        if (!preg_match('/\d/', $clean)) return 0.0;

        // sinal: só vale o "-" que vem antes do primeiro dígito
        $negative = preg_match('/^[^\d]*-/', $clean) === 1;
        $clean = str_replace('-', '', $clean);

        if (strpos($clean, ',') !== false) {
            // formato brasileiro: ponto = milhar, vírgula = decimal
            $clean = str_replace('.', '', $clean);
            $clean = str_replace(',', '.', $clean);
            // mais de uma vírgula: só a última é decimal
            $parts = explode('.', $clean);
            if (count($parts) > 2) {
                $decimal = array_pop($parts);
                $clean = implode('', $parts) . '.' . $decimal;
            }
        } elseif (substr_count($clean, '.') > 0) {
            if (preg_match('/^\d{1,3}(\.\d{3})+$/', $clean)) {
                $clean = str_replace('.', '', $clean); // "1.500" / "1.500.000" = milhar
            } else {
                $parts = explode('.', $clean);       // "1234.56" = decimal (vale o último ponto)
                $decimal = array_pop($parts);
                $clean = implode('', $parts) . '.' . $decimal;
            }
        }

        $number = (float) $clean;
        return $negative ? -$number : $number;
    }


    /**
     * Adiciona zeros à esquerda até atingir o comprimento informado.
     *
     * ```php
     * Methods::padLeftWithZeroes('123', 6); // '000123'
     * ```
     *
     * @param string $value  O valor a ser preenchido.
     * @param int    $length Comprimento final (padrão 6).
     * @return string
     */
    public static function padLeftWithZeroes(string $value, int $length = 6): string
    {
        return str_pad($value, $length, '0', STR_PAD_LEFT);
    }


    /**
     * Formata um número com duas casas decimais no padrão brasileiro.
     *
     * ```php
     * Methods::showDouble(2500.00);        // 'R$ 2.500,00'
     * Methods::showDouble(2500.00, false); // '2.500,00'
     * ```
     *
     * @param float|null $value O valor a ser formatado.
     * @param bool       $money true = com "R$ " na frente (padrão).
     * @return string|null O valor formatado, ou null se a entrada for null.
     */
    public static function showDouble(?float $value, bool $money = true): ?string
    {
        if ($value === null) return null;

        $formattedValue = number_format($value, 2, ',', '.');
        return $money ? "R$ $formattedValue" : $formattedValue;
    }


    /**
     * Retorna a parte inteira de um número, sem arredondar (trunca em direção a zero).
     *
     * ```php
     * Methods::showDoubleAsInt(2500.75); // 2500
     * Methods::showDoubleAsInt(-2.7);    // -2
     * ```
     *
     * @param float $value
     * @return int
     */
    public static function showDoubleAsInt(float $value): int
    {
        return (int) $value;
    }


    /**
     * Converte um valor em centavos (inteiro) para reais (float).
     *
     * ```php
     * Methods::showIntAsDouble(2500); // 25.0
     * Methods::showIntAsDouble(5);    // 0.05
     * ```
     *
     * @param int $value Valor em centavos.
     * @return float Valor em reais.
     */
    public static function showIntAsDouble(int $value): float
    {
        return round($value / 100, 2);
    }


    /**
     * Aplica uma máscara a uma string (cada "#" recebe um caractere do valor).
     *
     * ```php
     * Methods::maskString('11222333000199', '##.###.###/####-##'); // '11.222.333/0001-99'
     * ```
     *
     * @param string|null $value
     * @param string      $mask
     * @return string|null O valor mascarado, ou null se a entrada for null.
     */
    public static function maskString(?string $value, string $mask): ?string
    {
        return $value !== null ? self::mask($value, $mask) : null;
    }


    /**
     * Formata uma data/hora com uma máscara da função `date` do PHP.
     *
     * ```php
     * Methods::maskDate('2024-09-06', 'd/m/Y');          // '06/09/2024'
     * Methods::maskDate('2024-09-06 14:30:15', 'H:i:s'); // '14:30:15'
     * Methods::maskDate('data-invalida', 'd/m/Y');       // null
     * ```
     *
     * @param string|null $value Data/hora reconhecível por `strtotime`.
     * @param string      $mask  Máscara no formato da função `date`.
     * @return string|null A data formatada, ou null se a entrada for null, vazia ou inválida.
     */
    public static function maskDate(?string $value, string $mask): ?string
    {
        if ($value === null || trim($value) === '') return null;

        $timestamp = strtotime($value);
        return $timestamp === false ? null : date($mask, $timestamp);
    }


    /**
     * Converte uma data do formato brasileiro (dd/mm/aaaa) para o de banco (aaaa-mm-dd).
     *
     * ```php
     * Methods::convertDateToDbFormat('06/09/2024'); // '2024-09-06'
     * ```
     *
     * @param string|null $br_date
     * @return string|null
     */
    public static function convertDateToDbFormat(?string $br_date): ?string
    {
        return $br_date !== null ? implode("-", array_reverse(explode("/", trim($br_date)))) : null;
    }


    /**
     * Soma um período a uma data e retorna aaaa-mm-dd. Em caso de data ou período
     * inválido, devolve a data informada.
     *
     * ```php
     * Methods::addPeriodToDate(1, 'months', '2024-09-06'); // '2024-10-06'
     * ```
     *
     * @param int    $number     Quantidade.
     * @param string $period     'days', 'months', 'years' (qualquer unidade aceita pelo `strtotime`).
     * @param string $input_date Data aaaa-mm-dd.
     * @return string
     */
    public static function addPeriodToDate(int $number, string $period, string $input_date): string
    {
        $base = strtotime($input_date);
        if ($base === false) return $input_date;

        $result = strtotime("$number $period", $base);
        return $result === false ? $input_date : date('Y-m-d', $result);
    }


    /**
     * Retorna o último dia do mês de um período aaaa-mm (ou a data de hoje se o período for inválido).
     *
     * ```php
     * Methods::lastDayOfMonth('2024-02'); // '2024-02-29'
     * ```
     *
     * @param string $periodo Período aaaa-mm.
     * @return string Data aaaa-mm-dd.
     */
    public static function lastDayOfMonth(string $periodo): string
    {
        if (!preg_match('/^(\d{4})-(\d{1,2})/', trim($periodo), $m) || (int) $m[2] < 1 || (int) $m[2] > 12) {
            return date('Y-m-d');
        }
        return date('Y-m-t', mktime(0, 0, 0, (int) $m[2], 1, (int) $m[1]));
    }


    /**
     * Arredonda para cima com a precisão informada.
     *
     * ```php
     * Methods::RoundUp(3.14159, 2); // 3.15
     * Methods::RoundUp(3.14, 2);    // 3.14 (antes da 3.3.0 dava 3.15 por erro de ponto flutuante)
     * ```
     *
     * @param float $number
     * @param int   $precision Casas decimais (padrão 2).
     * @return float
     */
    public static function RoundUp(float $number, int $precision = 2): float
    {
        $factor = 10 ** $precision;
        // round(..., 9) remove o resíduo de ponto flutuante (3.14 * 100 = 314.00000000000006)
        return ceil(round($number * $factor, 9)) / $factor;
    }


    /**
     * Arredonda para baixo com a precisão informada.
     *
     * ```php
     * Methods::roundDown(3.14159, 2); // 3.14
     * ```
     *
     * @param float $number
     * @param int   $precision Casas decimais (padrão 2).
     * @return float
     */
    public static function roundDown(float $number, int $precision = 2): float
    {
        $factor = 10 ** $precision;
        return floor(round($number * $factor, 9)) / $factor;
    }


    /**
     * Mantém só os dígitos de uma string.
     *
     * ```php
     * Methods::onlyNumber('R$ 1.500,00'); // '150000'
     * Methods::onlyNumber('0');           // '0'
     * Methods::onlyNumber('abc');         // null
     * ```
     *
     * @param string|null $value
     * @return string|null Só os dígitos, ou null se não houver nenhum.
     */
    public static function onlyNumber(?string $value): ?string
    {
        if ($value === null) return null;

        $result = preg_replace('/\D/', '', $value);
        return $result !== '' ? $result : null;
    }


    /**
     * Mantém só letras sem acento (A-Z, a-z) e números.
     *
     * ```php
     * Methods::onlyLettersAndNumbers('ABC123!@#'); // 'ABC123'
     * Methods::onlyLettersAndNumbers('!@#');       // null
     * ```
     *
     * @param string|null $value
     * @return string|null
     */
    public static function onlyLettersAndNumbers(?string $value): ?string
    {
        if ($value === null) return null;

        $result = preg_replace('/[^A-Za-z0-9]/', '', $value);
        return $result !== '' ? $result : null;
    }


    /**
     * Retorna o primeiro nome.
     *
     * ```php
     * Methods::onlyFirstName('João da Silva'); // 'João'
     * Methods::onlyFirstName('');              // ''
     * ```
     *
     * @param string|null $value
     * @return string
     */
    public static function onlyFirstName(?string $value): string
    {
        $names = self::splitWords($value);
        return $names[0] ?? '';
    }


    /**
     * Retorna o primeiro e o segundo nome (ou só o primeiro, se houver um).
     *
     * ```php
     * Methods::onlyFirstAndSecondName('João da Silva'); // 'João da'
     * Methods::onlyFirstAndSecondName('Ana');           // 'Ana'
     * ```
     *
     * @param string|null $value
     * @return string
     */
    public static function onlyFirstAndSecondName(?string $value): string
    {
        $names = self::splitWords($value);
        return implode(' ', array_slice($names, 0, 2));
    }


    /**
     * Verifica se um texto está contido em outro (diferencia maiúsculas de minúsculas).
     *
     * ```php
     * Methods::contains('sol', 'O sol está brilhando'); // true
     * ```
     *
     * @param string $word
     * @param string $sentence
     * @return bool
     */
    public static function contains(string $word, string $sentence): bool
    {
        return str_contains($sentence, $word);
    }


    /**
     * Troca caracteres especiais por espaço, mantendo letras (com acento), números, "/" e ".".
     *
     * ```php
     * Methods::cleanStringChars('abc-123!@#'); // 'abc 123'
     * ```
     *
     * @param string|null $text
     * @return string
     */
    public static function cleanStringChars(?string $text): string
    {
        if ($text === null) return '';

        $pattern = '/[^0-9a-zA-ZáàâãéèêíïóôõöúçñÁÀÂÃÉÈÊÍÏÓÔÕÖÚÇÑ\/\.]/u';
        $result = preg_replace($pattern, ' ', $text);
        // texto com UTF-8 inválido: o modo /u falha (null); cai no modo byte a byte
        if ($result === null) {
            $result = preg_replace(substr($pattern, 0, -1), ' ', $text);
        }
        return trim((string) $result);
    }


    /**
     * Gera as iniciais de um nome para avatar (primeiro e segundo nome; nome único repete a inicial).
     *
     * ```php
     * Methods::getInitialsForAvatar('João da Silva'); // 'JD'
     * Methods::getInitialsForAvatar('Ana');           // 'AA'
     * ```
     *
     * @param string|null $fullName
     * @return string Iniciais em maiúsculas, ou '' se o nome estiver vazio.
     */
    public static function getInitialsForAvatar(?string $fullName): string
    {
        $names = self::splitWords(self::removeAccents((string) $fullName));
        if (!$names) return '';

        $first = self::firstChar($names[0]);
        $second = isset($names[1]) ? self::firstChar($names[1]) : $first;
        return self::upper($first . $second);
    }


    // ----------- VALIDACOES -----------

    /**
     * Lança exceção se o valor estiver vazio (null, '' ou só espaços).
     * A partir da 3.3.0 o texto "0" é um valor válido (antes era tratado como vazio).
     *
     * ```php
     * Methods::validateEmpty('Usuário', ''); // Exception: "O campo Usuário não pode ficar em branco!"
     * ```
     *
     * @param string      $field Nome do campo (vai na mensagem).
     * @param string|null $value
     * @throws \Exception
     */
    public static function validateEmpty(string $field, ?string $value): void
    {
        if ($value === null || trim($value) === '') {
            throw new \Exception("O campo " . $field . " não pode ficar em branco!");
        }
    }


    /**
     * Lança exceção se o CPF informado for inválido (vazio é ignorado).
     *
     * ```php
     * Methods::validateCpf('123.456.789-00'); // Exception: "CPF inválido!"
     * ```
     *
     * @param string|null $value
     * @throws \Exception
     */
    public static function validateCpf(?string $value): void
    {
        if (!empty($value) && !self::isCpfValid($value)) {
            throw new \Exception("CPF inválido!");
        }
    }


    /**
     * Lança exceção se o CNPJ informado for inválido (vazio é ignorado).
     * Aceita CNPJ numérico e o novo CNPJ alfanumérico (Receita Federal, a partir de jul/2026).
     *
     * ```php
     * Methods::validateCnpj('12.345.678/0001-96'); // Exception: "CNPJ inválido!"
     * ```
     *
     * @param string|null $value
     * @throws \Exception
     */
    public static function validateCnpj(?string $value): void
    {
        if (!empty($value) && !self::isCnpjValid($value)) {
            throw new \Exception("CNPJ inválido!");
        }
    }


    /**
     * Valida CPF ou CNPJ (decide pelo tamanho; com letras é CNPJ). Vazio é ignorado.
     * Antes da 3.3.0 esta função não validava nada (condição sempre falsa).
     *
     * ```php
     * Methods::validateCpfCnpj('123.456.789-09');     // ok (CPF)
     * Methods::validateCpfCnpj('12.ABC.345/01DE-35'); // ok (CNPJ alfanumérico)
     * Methods::validateCpfCnpj('111.111.111-11');     // InvalidArgumentException: "CPF inválido!"
     * ```
     *
     * @param string|null $value
     * @throws \InvalidArgumentException
     */
    public static function validateCpfCnpj(?string $value): void
    {
        if ($value === null || trim($value) === '') return;

        $normalized = self::normalizeDocument($value);
        $isCnpj = strlen($normalized) > 11 || preg_match('/[A-Z]/', $normalized) === 1;

        if (!$isCnpj) {
            if (!self::isCpfValid($normalized)) {
                throw new \InvalidArgumentException("CPF inválido!");
            }
        } elseif (!self::isCnpjValid($normalized)) {
            throw new \InvalidArgumentException("CNPJ inválido!");
        }
    }


    /**
     * Lança exceção se o e-mail for inválido (vazio é ignorado).
     *
     * ```php
     * Methods::validateEmail('exemplo@dominiocom'); // Exception: "E-mail inválido!"
     * ```
     *
     * @param string|null $value
     * @throws \Exception
     */
    public static function validateEmail(?string $value): void
    {
        if (!empty($value) && !self::isEmailValid($value)) {
            throw new \Exception("E-mail inválido!");
        }
    }


    /**
     * Retorna a URL atual da requisição (protocolo + host + caminho).
     *
     * Segurança (3.3.0): o host vem do cabeçalho Host, que o visitante controla. Agora ele
     * é validado (só domínio/IP e porta); host inválido cai para SERVER_NAME. Caracteres de
     * controle são removidos do caminho. Mesmo assim, ao imprimir em HTML, escape o valor
     * (`e()` no Laravel ou `htmlspecialchars`). Fora de uma requisição web (CLI) retorna
     * "http://localhost/".
     *
     * ```php
     * Methods::currentUrl(); // 'https://www.exemplo.com/pagina/atual?x=1'
     * ```
     *
     * @return string
     */
    public static function currentUrl(): string
    {
        $https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';

        $hostPattern = '/^(\[[0-9a-fA-F:.]+\]|[A-Za-z0-9](?:[A-Za-z0-9.-]{0,252}))(:\d{1,5})?$/';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        if (!preg_match($hostPattern, $host)) {
            $host = (string) ($_SERVER['SERVER_NAME'] ?? '');
            if (!preg_match($hostPattern, $host)) $host = 'localhost';
        }

        $uri = preg_replace('/[\x00-\x1F\x7F]/', '', (string) ($_SERVER['REQUEST_URI'] ?? '/'));
        if ($uri === '' || $uri[0] !== '/') $uri = '/' . $uri;

        return ($https ? 'https' : 'http') . '://' . $host . $uri;
    }


    // ----------- FUNCOES -----------

    /**
     * Saudação conforme a hora: 'bom dia' (6h–12h), 'boa tarde' (13h–18h), 'boa noite' (demais).
     *
     * @return string
     */
    public static function greeting(): string
    {
        $hour = (int) date('H');
        if ($hour >= 6 && $hour <= 12) return 'bom dia';
        if ($hour > 12 && $hour <= 18) return 'boa tarde';
        return 'boa noite';
    }


    /**
     * Adiciona o nono dígito a celular de 10 dígitos (DDD + 8), quando o número começa com 7, 8 ou 9.
     * Outros tamanhos voltam sem alteração.
     *
     * ```php
     * Methods::addNinthDigit('1198765432'); // '11998765432'
     * ```
     *
     * @param int|string|null $phone_in
     * @return string
     */
    public static function addNinthDigit($phone_in): string
    {
        $phone_in = trim((string) $phone_in);

        if (strlen($phone_in) === 10 && in_array(substr($phone_in, 2, 1), ['7', '8', '9'], true)) {
            return substr($phone_in, 0, 2) . '9' . substr($phone_in, 2);
        }
        return $phone_in;
    }


    /**
     * Diferença em anos completos entre duas datas (negativa se a final for anterior). 0 se inválidas.
     *
     * ```php
     * Methods::differenceInYears('2000-01-01', '2023-09-06'); // 23
     * Methods::differenceInYears('2000-06-10', '2001-06-09'); // 0 (ainda não fez 1 ano)
     * ```
     *
     * @param string $start_date
     * @param string $end_date
     * @return int
     */
    public static function differenceInYears(string $start_date, string $end_date): int
    {
        try {
            $interval = (new \DateTime($start_date))->diff(new \DateTime($end_date));
            return $interval->invert ? -$interval->y : $interval->y;
        } catch (\Exception $e) {
            return 0;
        }
    }


    /**
     * Diferença em meses completos entre duas datas (negativa se a final for anterior). 0 se inválidas.
     *
     * ```php
     * Methods::differenceInMonths('2023-01-01', '2024-09-06'); // 20
     * ```
     *
     * @param string $start_date
     * @param string $end_date
     * @return int
     */
    public static function differenceInMonths(string $start_date, string $end_date): int
    {
        try {
            $interval = (new \DateTime($start_date))->diff(new \DateTime($end_date));
            $months = ($interval->y * 12) + $interval->m;
            return $interval->invert ? -$months : $months;
        } catch (\Exception $e) {
            return 0;
        }
    }


    /**
     * Diferença em dias (sempre positiva) entre duas datas. 0 se inválidas.
     *
     * ```php
     * Methods::differenceInDays('2023-01-01', '2023-01-31'); // 30
     * ```
     *
     * @param string $start_date
     * @param string $end_date
     * @return int
     */
    public static function differenceInDays(string $start_date, string $end_date): int
    {
        try {
            return (int) (new \DateTime($start_date))->diff(new \DateTime($end_date))->days;
        } catch (\Exception $e) {
            return 0;
        }
    }


    /**
     * Divide um montante em parcelas com variação aleatória (a última fecha o total exato).
     *
     * ```php
     * Methods::generateVariation(300, 5, 3); // ex.: [98.25, 101.5, 100.25]
     * ```
     *
     * @param float $amount       Montante total.
     * @param float $variationPct Variação máxima, em %, sobre o valor médio da parcela.
     * @param int   $installments Número de parcelas (mínimo 1).
     * @return float[]
     * @throws \InvalidArgumentException Se $installments < 1.
     */
    public static function generateVariation(float $amount, float $variationPct, int $installments): array
    {
        if ($installments < 1) {
            throw new \InvalidArgumentException('O número de parcelas deve ser no mínimo 1.');
        }

        $valorParcela = $amount / $installments;
        $decimalVariacao = abs($variationPct) / 100;
        $variacaoMin = $valorParcela * (1 - $decimalVariacao);
        $variacaoMax = $valorParcela * (1 + $decimalVariacao);

        $lista = [];
        $total = 0.0;
        for ($i = 0; $i < $installments - 1; $i++) {
            $fator = random_int(0, PHP_INT_MAX) / PHP_INT_MAX;
            $variacao = round($variacaoMin + ($variacaoMax - $variacaoMin) * $fator, 2);
            $total += $variacao;
            $lista[] = $variacao;
        }
        $lista[] = round($amount - $total, 2);

        return $lista;
    }


    /**
     * Aplica uma máscara: cada "#" recebe o próximo caractere do valor; o resto da máscara é copiado.
     *
     * ```php
     * Methods::mask('00100200300', '###.###.###-##'); // '001.002.003-00'
     * Methods::mask('08665110', '#####-###');         // '08665-110'
     * ```
     *
     * @param string $val
     * @param string $mask
     * @return string
     */
    public static function mask(string $val, string $mask): string
    {
        if ($val === '') return '';

        $maskared = '';
        $k = 0;
        $length = strlen($mask);
        for ($i = 0; $i < $length; $i++) {
            if ($mask[$i] === '#') {
                if (isset($val[$k])) $maskared .= $val[$k++];
            } else {
                $maskared .= $mask[$i];
            }
        }
        return $maskared;
    }


    /**
     * Verifica se um CPF é válido (aceita com ou sem pontuação).
     *
     * ```php
     * Methods::isCpfValid('123.456.789-09'); // true
     * Methods::isCpfValid('111.111.111-11'); // false (antes da 3.3.0 o formatado passava)
     * ```
     *
     * @param string|null $cpf
     * @return bool
     */
    public static function isCpfValid(?string $cpf): bool
    {
        $digits = preg_replace('/\D/', '', (string) $cpf);

        if (strlen($digits) !== 11 || preg_match('/^(\d)\1{10}$/', $digits)) {
            return false;
        }

        for ($t = 9; $t < 11; $t++) {
            $sum = 0;
            for ($i = 0; $i < $t; $i++) {
                $sum += (int) $digits[$i] * (($t + 1) - $i);
            }
            $verifier = ((10 * $sum) % 11) % 10;
            if ($verifier !== (int) $digits[$t]) return false;
        }

        return true;
    }


    /**
     * Verifica se um e-mail tem formato válido (filtro nativo do PHP + domínio com extensão).
     *
     * ```php
     * Methods::isEmailValid('user@domain.co');   // true
     * Methods::isEmailValid('user@site.online'); // true (antes da 3.3.0 dava false)
     * Methods::isEmailValid('invalid-email@');   // false
     * ```
     *
     * @param string|null $email
     * @return bool
     */
    public static function isEmailValid(?string $email): bool
    {
        $email = trim((string) $email);
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }
        $domain = substr(strrchr($email, '@'), 1);
        return preg_match('/\.[A-Za-z]{2,63}$/', $domain) === 1;
    }


    /**
     * Verifica se um CNPJ é válido — numérico ou alfanumérico (a partir de jul/2026, a Receita
     * Federal passou a emitir CNPJ com letras nas 12 primeiras posições; os 2 dígitos
     * verificadores continuam numéricos). Aceita com ou sem pontuação.
     *
     * ```php
     * Methods::isCnpjValid('11.222.333/0001-81');  // true
     * Methods::isCnpjValid('12.ABC.345/01DE-35');  // true (alfanumérico)
     * Methods::isCnpjValid('00.000.000/0000-00');  // false
     * ```
     *
     * @param string|null $cnpj
     * @return bool
     */
    public static function isCnpjValid(?string $cnpj): bool
    {
        $value = self::normalizeDocument((string) $cnpj);

        if (!preg_match('/^[A-Z0-9]{12}\d{2}$/', $value) || preg_match('/^(.)\1{13}$/', $value)) {
            return false;
        }

        // cada caractere vale (código ASCII − 48): dígitos 0–9, letras A=17 … Z=42
        $values = array_map(function ($char) {
            return ord($char) - 48;
        }, str_split($value));

        $weights = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        for ($t = 12; $t < 14; $t++) {
            $sum = 0;
            for ($i = 0; $i < $t; $i++) {
                $sum += $values[$i] * $weights[$i];
            }
            $remainder = $sum % 11;
            $verifier = $remainder < 2 ? 0 : 11 - $remainder;
            if ($verifier !== $values[$t]) return false;
            array_unshift($weights, 6); // segundo dígito: pesos 6,5,4,3,2,9,8,7,6,5,4,3,2
        }

        return true;
    }


    /**
     * Gera uma miniatura JPEG mantendo a proporção da imagem original.
     * Aceita JPEG, PNG, GIF e WEBP de origem (transparência vira fundo branco). Requer a extensão GD.
     *
     * Desde a 3.3.0 é `static` (chamar pela instância continua funcionando) e valida a entrada.
     * O caminho dos arquivos é responsabilidade de quem chama: nunca monte $source_file/$dst_file
     * com texto vindo do usuário sem validar.
     *
     * ```php
     * Methods::image_thumbnail(150, 150, 'original.jpg', 'miniatura.jpg', 75);
     * ```
     *
     * @param int    $new_width   Largura máxima, em pixels.
     * @param int    $new_height  Altura máxima, em pixels.
     * @param string $source_file Caminho da imagem original.
     * @param string $dst_file    Caminho do JPEG gerado.
     * @param int    $quality     Qualidade de 0 a 100 (padrão 60).
     * @throws \InvalidArgumentException Arquivo ausente, formato não suportado ou dimensões inválidas.
     * @throws \RuntimeException         GD ausente ou falha ao gerar a imagem.
     */
    public static function image_thumbnail(int $new_width, int $new_height, string $source_file, string $dst_file, int $quality = 60): void
    {
        if (!function_exists('imagecreatetruecolor')) {
            throw new \RuntimeException('A extensão GD do PHP é necessária para gerar miniaturas.');
        }
        if ($new_width < 1 || $new_height < 1) {
            throw new \InvalidArgumentException('Largura e altura devem ser maiores que zero.');
        }
        if (!is_file($source_file) || !is_readable($source_file)) {
            throw new \InvalidArgumentException("Imagem de origem não encontrada: $source_file");
        }

        $info = @getimagesize($source_file);
        if ($info === false || $info[0] < 1 || $info[1] < 1) {
            throw new \InvalidArgumentException('O arquivo de origem não é uma imagem válida.');
        }
        [$old_width, $old_height, $type] = $info;

        $loaders = [
            IMAGETYPE_JPEG => 'imagecreatefromjpeg',
            IMAGETYPE_PNG  => 'imagecreatefrompng',
            IMAGETYPE_GIF  => 'imagecreatefromgif',
            IMAGETYPE_WEBP => 'imagecreatefromwebp',
        ];
        if (!isset($loaders[$type]) || !function_exists($loaders[$type])) {
            throw new \InvalidArgumentException('Formato de imagem não suportado (use JPEG, PNG, GIF ou WEBP).');
        }

        $ratio = $old_width / $old_height;
        if ($new_width / $new_height > $ratio) {
            $new_width = $new_height * $ratio;
        } else {
            $new_height = $new_width / $ratio;
        }
        $new_width = max(1, (int) round($new_width));
        $new_height = max(1, (int) round($new_height));

        $old_image = @$loaders[$type]($source_file);
        $new_image = imagecreatetruecolor($new_width, $new_height);
        if (!$old_image || !$new_image) {
            throw new \RuntimeException('Falha ao carregar ou criar a imagem.');
        }

        imagefill($new_image, 0, 0, imagecolorallocate($new_image, 255, 255, 255));
        imagecopyresampled($new_image, $old_image, 0, 0, 0, 0, $new_width, $new_height, $old_width, $old_height);
        $ok = imagejpeg($new_image, $dst_file, max(0, min(100, $quality)));

        imagedestroy($old_image);
        imagedestroy($new_image);

        if (!$ok) {
            throw new \RuntimeException("Falha ao gravar a miniatura em: $dst_file");
        }
    }


    /**
     * Converte cor hexadecimal (#RGB ou #RRGGBB, com ou sem "#") para "R,G,B" (ou "R,G,B,A").
     * Se não for hexadecimal válido, devolve a entrada como veio.
     *
     * ```php
     * Methods::convertHexToRgb('#FF5733');      // '255,87,51'
     * Methods::convertHexToRgb('#FF5733', 0.5); // '255,87,51,0.5'
     * Methods::convertHexToRgb('#FF5733', true);// '255,87,51,1'
     * ```
     *
     * @param string          $hex
     * @param float|bool|null $alpha Transparência de 0 a 1 (true = 1). null/false = sem transparência.
     * @return string
     */
    public static function convertHexToRgb(string $hex, $alpha = null): string
    {
        // PROVISÓRIO (PHP 8.0): o tipo do $alpha seria declarado como float|bool|null; ficou sem
        // tipo para aceitar também chamadas antigas que passavam 0/1 como inteiro.
        $value = ltrim(trim($hex), '#');
        if (!preg_match('/^([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $value)) {
            return $hex;
        }
        if (strlen($value) === 3) {
            $value = $value[0] . $value[0] . $value[1] . $value[1] . $value[2] . $value[2];
        }

        $rgb = hexdec(substr($value, 0, 2)) . ',' . hexdec(substr($value, 2, 2)) . ',' . hexdec(substr($value, 4, 2));

        if ($alpha === null || $alpha === false) return $rgb;
        $a = $alpha === true ? 1 : max(0, min(1, (float) $alpha));
        return $rgb . ',' . $a;
    }


    /**
     * Converte "R,G,B" para hexadecimal "#rrggbb" (valores limitados a 0–255).
     *
     * ```php
     * Methods::convertRgbToHex('255,87,51'); // '#ff5733'
     * ```
     *
     * @param string $rgb
     * @return string
     * @throws \InvalidArgumentException Se não houver três números.
     */
    public static function convertRgbToHex(string $rgb): string
    {
        if (preg_match_all('/\d+/', $rgb, $m) < 3) {
            throw new \InvalidArgumentException('Informe a cor no formato "R,G,B".');
        }
        $c = array_map(function ($v) {
            return max(0, min(255, (int) $v));
        }, array_slice($m[0], 0, 3));

        return sprintf('#%02x%02x%02x', $c[0], $c[1], $c[2]);
    }


    /**
     * Normaliza um texto para identificadores/URLs: remove acentos e troca símbolos por "_".
     *
     * ```php
     * Methods::sanitizeString('Olá, mundo! Como vai você?'); // 'Ola__mundo__Como_vai_voce_'
     * ```
     *
     * @param string|null $string
     * @return string
     */
    public static function sanitizeString(?string $string): string
    {
        $symbols = [' ', '-', '(', ')', ',', ';', ':', '|', '!', '"', '#', '$', '%', '&', '/', '=', '?', '~', '^', '>', '<', 'ª', 'º', "'", '*', '+', '@', '\\', '[', ']', '{', '}'];
        return str_replace($symbols, '_', self::removeAccents((string) $string));
    }


    /**
     * Data por extenso em português, no fuso informado (padrão America/Recife).
     *
     * Desde a 3.3.0 NÃO altera mais o fuso horário global da aplicação (antes chamava
     * date_default_timezone_set). Usa a extensão intl se existir; senão, os nomes em pt-BR fixos.
     *
     * ```php
     * Methods::getFullDateInBrazilianFormat();                         // 'domingo, 10 de setembro de 2023'
     * Methods::getFullDateInBrazilianFormat('America/Sao_Paulo', new \DateTime('2024-01-05'));
     * ```
     *
     * @param string                  $timezone
     * @param \DateTimeInterface|null $date Data a formatar (padrão: agora).
     * @return string
     */
    public static function getFullDateInBrazilianFormat(string $timezone = 'America/Recife', ?\DateTimeInterface $date = null): string
    {
        $tz = new \DateTimeZone($timezone);
        $date = $date ? (new \DateTime('@' . $date->getTimestamp()))->setTimezone($tz) : new \DateTime('now', $tz);

        if (class_exists(\IntlDateFormatter::class)) {
            $formatter = new \IntlDateFormatter(
                'pt_BR',
                \IntlDateFormatter::FULL,
                \IntlDateFormatter::NONE,
                $timezone,
                \IntlDateFormatter::GREGORIAN,
                "eeee, dd 'de' MMMM 'de' yyyy"
            );
            $formatted = $formatter->format($date);
            if ($formatted !== false) return trim($formatted);
        }

        $dias = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];
        $meses = [1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
        return $dias[(int) $date->format('w')] . ', ' . $date->format('d') . ' de ' . $meses[(int) $date->format('n')] . ' de ' . $date->format('Y');
    }


    /**
     * Escreve um valor em reais por extenso.
     *
     * Aceita número ou texto ("1.234,56", "R$ 10,00"). Negativos começam com "menos".
     * Na 3.3.0: corrigido "dezessete" (antes "dezesete") e "mil" no início (antes "um mil").
     *
     * ```php
     * Methods::numberInWords(1234.56);  // 'mil, duzentos e trinta e quatro reais e cinquenta e seis centavos'
     * Methods::numberInWords('17,00');  // 'dezessete reais'
     * Methods::numberInWords(0);        // 'zero'
     * ```
     *
     * @param float|int|string $value
     * @return string
     * @throws \InvalidArgumentException Para valores acima de 999 quatrilhões.
     */
    public static function numberInWords($value): string
    {
        // PROVISÓRIO (PHP 8.0): o parâmetro seria declarado float|int|string; ficou sem tipo
        // para continuar aceitando as mesmas chamadas da versão anterior.
        if (is_string($value)) {
            $value = self::doubleBase($value) ?? 0.0;
        }
        $value = round((float) $value, 2);

        if ($value < 0) {
            return 'menos ' . self::numberInWords(-$value);
        }
        if ($value >= 1e18) {
            throw new \InvalidArgumentException('Valor grande demais para escrever por extenso.');
        }

        $singularUnits = ["centavo", "real", "mil", "milhão", "bilhão", "trilhão", "quatrilhão"];
        $pluralUnits = ["centavos", "reais", "mil", "milhões", "bilhões", "trilhões", "quatrilhões"];

        $hundreds = ["", "cem", "duzentos", "trezentos", "quatrocentos", "quinhentos", "seiscentos", "setecentos", "oitocentos", "novecentos"];
        $tens = ["", "dez", "vinte", "trinta", "quarenta", "cinquenta", "sessenta", "setenta", "oitenta", "noventa"];
        $teens = ["dez", "onze", "doze", "treze", "quatorze", "quinze", "dezesseis", "dezessete", "dezoito", "dezenove"];
        $units = ["", "um", "dois", "três", "quatro", "cinco", "seis", "sete", "oito", "nove"];

        $zeroCount = 0;

        $integer = explode(".", number_format($value, 2, ".", "."));
        $cont = count($integer);
        for ($i = 0; $i < $cont; $i++) {
            $integer[$i] = str_pad($integer[$i], 3, '0', STR_PAD_LEFT);
        }

        $end = $cont - ($integer[$cont - 1] > 0 ? 1 : 2);
        $resultText = '';
        for ($i = 0; $i < $cont; $i++) {
            $group = $integer[$i];
            $rc = (($group > 100) && ($group < 200)) ? "cento" : $hundreds[(int) $group[0]];
            $rd = ($group[1] < 2) ? "" : $tens[(int) $group[1]];
            $ru = ($group > 0) ? (($group[1] == 1) ? $teens[(int) $group[2]] : $units[(int) $group[2]]) : "";

            $r = $rc . (($rc && ($rd || $ru)) ? " e " : "") . $rd . (($rd && $ru) ? " e " : "") . $ru;
            $t = $cont - 1 - $i;
            $r .= $r ? " " . ($group > 1 ? $pluralUnits[$t] : $singularUnits[$t]) : "";
            if ($group == "000") {
                $zeroCount++;
            } elseif ($zeroCount > 0) {
                $zeroCount--;
            }
            if (($t == 1) && ($zeroCount > 0) && ($integer[0] > 0)) {
                $r .= (($zeroCount > 1) ? " de " : "") . $pluralUnits[$t];
            }
            if ($r) {
                $resultText = $resultText . ((($i > 0) && ($i <= $end) && ($integer[0] > 0) && ($zeroCount < 1)) ? (($i < $end) ? ", " : " e ") : " ") . $r;
            }
        }

        $resultText = trim(preg_replace('/\s{2,}/', ' ', $resultText));
        // "um mil" → "mil" (só quando o valor começa com mil: 1.000 a 1.999)
        $resultText = preg_replace('/^um mil(?=[ ,]|$)/u', 'mil', $resultText);

        return $resultText !== '' ? $resultText : 'zero';
    }


    // ----------- AUXILIARES INTERNOS -----------

    /** Divide um texto em palavras (qualquer espaço em branco), sem vazios. */
    private static function splitWords(?string $value): array
    {
        $value = trim((string) $value);
        if ($value === '') return [];
        return preg_split('/\s+/u', $value) ?: explode(' ', $value);
    }

    /** Remove acentos comuns do português. */
    private static function removeAccents(string $value): string
    {
        return strtr($value, [
            'á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'ä' => 'a',
            'Á' => 'A', 'À' => 'A', 'Ã' => 'A', 'Â' => 'A', 'Ä' => 'A',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'Í' => 'I', 'Ì' => 'I', 'Î' => 'I', 'Ï' => 'I',
            'ó' => 'o', 'ò' => 'o', 'õ' => 'o', 'ô' => 'o', 'ö' => 'o',
            'Ó' => 'O', 'Ò' => 'O', 'Õ' => 'O', 'Ô' => 'O', 'Ö' => 'O',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'Ú' => 'U', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U',
            'ñ' => 'n', 'Ñ' => 'N', 'ç' => 'c', 'Ç' => 'C',
        ]);
    }

    /** Primeiro caractere (multibyte quando a extensão mbstring existir). */
    private static function firstChar(string $value): string
    {
        return function_exists('mb_substr') ? mb_substr($value, 0, 1, 'UTF-8') : substr($value, 0, 1);
    }

    /** Maiúsculas (multibyte quando a extensão mbstring existir). */
    private static function upper(string $value): string
    {
        return function_exists('mb_strtoupper') ? mb_strtoupper($value, 'UTF-8') : strtoupper($value);
    }

    /** CPF/CNPJ só com letras maiúsculas e dígitos (sem pontuação nem espaços). */
    private static function normalizeDocument(string $value): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper($value));
    }
}
