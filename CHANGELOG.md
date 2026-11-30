# Changelog

## 3.4.0 — 30/11/2026

### Camada de compatibilidade (PROVISÓRIA) com o pacote antigo `metodos-php`
- Nova pasta `compat/` com a classe **`Andersonhsilva\MetodosPhp\Metodos`**: **cópia fiel** da
  versão 2.16 do `andersonhsilva/metodos-php` (49 métodos em português — `double_base`,
  `exibir_double`, `mascara_data`, `somente_numero`, `validar_cpf`…), sem nenhuma mudança de
  código, para que os sistemas que chamam `Metodos::` (Toovel, ShotHub, ConectaClinic) troquem de
  pacote sem mudar uma linha e com o mesmo resultado de antes (inclusive os defeitos antigos).
- A classe está marcada `@deprecated`; o cabeçalho de `compat/Metodos.php` traz a tabela
  método antigo → método novo, para a migração de cada sistema.
- Autoload: `"Andersonhsilva\\MetodosPhp\\": "compat/"`. Remover junto com a pasta quando nenhum
  sistema usar mais `Metodos::` (ver `extra.compatibilidade-metodos` no `composer.json`).
- Testes: 44 testes (190 verificações) em PHP 8.0 e 8.3, incluindo `MetodosCompatTest`.

## 3.3.0 — 30/11/2026

Versão de revisão de segurança e correções. Passa a ser o **único pacote** de métodos
(o `andersonhsilva/metodos-php` foi descontinuado; mesma classe e mesmo namespace).

### Compatibilidade
- **PHP `^8.0`** (antes `^8.2`) — **PROVISÓRIO**, por causa dos sistemas Toovel em PHP 8.0.
  Ver a nota no README e a chave `extra.compatibilidade-php` do `composer.json`.
- PHPUnit `^9.6 || ^10.5 || ^11.3` para os testes rodarem do PHP 8.0 ao 8.3+.
- Removido o campo `version` do `composer.json` (a versão vem da tag do git) e corrigido
  `minimum-stable` → `minimum-stability`.

### Segurança / validação
- **`validateCpfCnpj` não validava nada** (condição `!$value && !empty($value)` sempre falsa):
  agora valida CPF ou CNPJ de verdade.
- **`isCpfValid` aceitava CPF falso formatado** (`111.111.111-11`): a checagem de dígitos
  repetidos agora é feita só sobre os números.
- **`validateCnpj` / `validateCpfCnpj` com texto sem números** davam erro fatal de tipo
  (`TypeError`); agora lançam "CNPJ inválido!".
- **`currentUrl`**: o host (cabeçalho `Host`, controlado pelo visitante) agora é validado e
  cai para `SERVER_NAME` se for inválido; caracteres de controle saem do caminho; não gera
  aviso fora de requisição web (CLI).
- **`getFullDateInBrazilianFormat`** alterava o fuso horário global da aplicação
  (`date_default_timezone_set`); não altera mais.
- **`image_thumbnail`** valida arquivo, formato e dimensões, lança exceções claras e passou a
  ser `static` (chamar pela instância continua funcionando). Aceita JPEG, PNG, GIF e WEBP.
- **`generateVariation`** usa `random_int` e recusa número de parcelas menor que 1
  (antes: divisão por zero).

### Novidades
- **CNPJ alfanumérico** em `isCnpjValid`, `validateCnpj` e `validateCpfCnpj` (regra da Receita
  Federal em vigor desde jul/2026: letras nas 12 primeiras posições, valor = código ASCII − 48).
- `numberInWords` aceita texto (`'1.234,56'`) e valores negativos ("menos ...").
- `getFullDateInBrazilianFormat` aceita fuso e data; funciona sem a extensão intl.
- `convertHexToRgb` aceita transparência decimal (`0.5`) e devolve a entrada se não for hex.

### Correções
- `RoundUp`/`roundDown`: erro de ponto flutuante (`RoundUp(3.14)` dava `3.15`).
- `showIntAsDouble(5)` dava `0.5` (agora `0.05`); `showDoubleAsInt` não quebra com números grandes.
- `doubleBase('2500.50')` dava `250050` (agora `2500.5`); `'1.500'` continua `1500`.
- `maskDate` e `addPeriodToDate` com data inválida devolviam 01/01/1970.
- `lastDayOfMonth` com período inválido gerava aviso.
- `onlyNumber('0')` devolvia `null`; `null` na entrada gerava aviso de descontinuação (PHP 8.1+).
- `cleanStringChars` podia corromper acentos (regex sem `/u`).
- `differenceInYears`/`differenceInMonths` alteravam a data inicial e erravam o ajuste.
- `isEmailValid` recusava domínios como `.online` e `.digital` (agora usa o filtro nativo).
- `validateEmpty` tratava `"0"` como vazio; agora vazio é `null`, `''` ou só espaços.
- `numberInWords`: "dezesete" → "dezessete", "um mil" → "mil", espaço duplo em "um milhão de reais".
- `convertRgbToHex` limita valores a 0–255 e lança exceção se a cor estiver incompleta.
- `sanitizeString` cobre mais acentos maiúsculos e símbolos.

### Testes
- De 29 para 41 testes (130 verificações), rodando em PHP 8.0 (PHPUnit 9.6) e 8.3 (PHPUnit 11).

## 3.2.2 — 11/10/2024
- Última versão anterior (PHP ^8.2).
