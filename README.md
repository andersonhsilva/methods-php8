# methods-php8 — Métodos PHP para uso diário

Biblioteca *Open Source* (MIT) com métodos estáticos para o dia a dia: valores em reais,
máscaras, datas, validação de CPF/CNPJ (inclusive o **CNPJ alfanumérico**) e e-mail, cores,
miniaturas de imagem e valores por extenso.

> **Substitui o pacote antigo `andersonhsilva/metodos-php`**, que está descontinuado.
> - Quem usava a classe antiga em português (`Andersonhsilva\MetodosPhp\Metodos`, chamada
>   como `Metodos::double_base(...)`) continua funcionando **sem mudar código**: o pacote traz
>   uma **camada de compatibilidade provisória** em `compat/Metodos.php`, cópia fiel da 2.16.
> - O caminho recomendado é migrar para a classe nova `Andersonhsilva\MethodsPhp\Methods`.
>   A tabela método antigo → método novo está no cabeçalho de `compat/Metodos.php`.

## Compatibilidade

| Versão | PHP |
|---|---|
| 3.3.x | **8.0 ou superior** (testado em 8.0 e 8.3) |
| 3.0 – 3.2 | 8.2 ou superior |

> ⚠️ **PROVISÓRIO:** a exigência é `^8.0` só porque ainda há sistemas em produção em PHP 8.0
> (Toovel: apb-patrimonial e lynks). Quando todos estiverem em PHP 8.2+, volte para `^8.2`
> no `composer.json`, remova a chave `extra.compatibilidade-php` e revise os trechos marcados
> com `PROVISÓRIO (PHP 8.0)` em `src/Methods.php`.

Extensões opcionais: `mbstring` (iniciais com acento), `intl` (data por extenso; há
alternativa sem ela) e `gd` (obrigatória só para `image_thumbnail`).

## Instalação

```bash
composer require andersonhsilva/methods-php8
```

Migrando do pacote antigo (o alias `'Metodos' => Andersonhsilva\MetodosPhp\Metodos::class` no
`config/app.php` pode ficar como está):

```bash
composer remove andersonhsilva/metodos-php
composer require andersonhsilva/methods-php8:^3.4
```

Uso direto:

```php
use Andersonhsilva\MethodsPhp\Methods;

echo Methods::showDouble(2500); // R$ 2.500,00
```

Opcional no Laravel (atalho global `Methods::` nas views): em `config/app.php`, no array
`'aliases'`, adicione `'Methods' => Andersonhsilva\MethodsPhp\Methods::class,`.

## Métodos disponíveis

**Valores e números**
- `doubleBase(?string)` — texto monetário → float (`'R$ 2.500,00'` → `2500.0`; entende `'2500.50'`).
- `showDouble(?float, bool $money = true)` — float → `'R$ 2.500,00'` ou `'2.500,00'`.
- `showDoubleAsInt(float)` — parte inteira, sem arredondar.
- `showIntAsDouble(int)` — centavos → reais (`2500` → `25.0`).
- `RoundUp(float, int $precision = 2)` / `roundDown(...)` — arredonda para cima / para baixo.
- `padLeftWithZeroes(string, int $length = 6)` — zeros à esquerda.
- `numberInWords(float|int|string)` — valor em reais por extenso (aceita `'1.234,56'`; negativos com "menos").
- `generateVariation(float $amount, float $variationPct, int $installments)` — parcelas com variação aleatória que fecham o total.

**Textos**
- `onlyNumber(?string)`, `onlyLettersAndNumbers(?string)` — filtram caracteres.
- `onlyFirstName(?string)`, `onlyFirstAndSecondName(?string)` — partes do nome.
- `getInitialsForAvatar(?string)` — iniciais (`'João da Silva'` → `'JD'`).
- `contains(string $word, string $sentence)` — contém?
- `cleanStringChars(?string)` — troca símbolos por espaço (mantém acentos).
- `sanitizeString(?string)` — remove acentos e troca símbolos por `_` (para identificadores/URLs).
- `mask(string, string)` / `maskString(?string, string)` — máscara com `#` (`'##.###.###/####-##'`).

**Datas**
- `maskDate(?string, string $mask)` — formata data/hora (`'d/m/Y'`); data inválida → `null`.
- `convertDateToDbFormat(?string)` — `dd/mm/aaaa` → `aaaa-mm-dd`.
- `addPeriodToDate(int, string $period, string $date)` — soma dias/meses/anos.
- `lastDayOfMonth(string 'aaaa-mm')` — último dia do mês.
- `differenceInYears`, `differenceInMonths`, `differenceInDays` — diferença entre datas.
- `getFullDateInBrazilianFormat(string $tz = 'America/Recife', ?DateTimeInterface $date = null)` — data por extenso.
- `greeting()` — "bom dia" / "boa tarde" / "boa noite".

**Validações** (as `validate*` lançam exceção; as `is*` retornam `bool`)
- `isCpfValid(?string)`, `validateCpf(?string)`.
- `isCnpjValid(?string)`, `validateCnpj(?string)` — CNPJ numérico **e alfanumérico** (Receita Federal, a partir de jul/2026).
- `validateCpfCnpj(?string)` — decide entre CPF e CNPJ pelo tamanho.
- `isEmailValid(?string)`, `validateEmail(?string)`.
- `validateEmpty(string $field, ?string $value)` — vazio ou só espaços → exceção (`"0"` é válido).

**Outros**
- `currentUrl()` — URL da requisição atual (host validado; escape ao imprimir em HTML).
- `addNinthDigit(int|string|null)` — nono dígito em celular de 10 dígitos.
- `convertHexToRgb(string, float|bool|null $alpha = null)` / `convertRgbToHex(string)` — cores.
- `image_thumbnail(int $w, int $h, string $src, string $dst, int $quality = 60)` — miniatura JPEG (requer GD).

A documentação completa de cada método (parâmetros, retorno e exemplos) está no próprio
`src/Methods.php`. As mudanças de cada versão estão no [CHANGELOG](./CHANGELOG.md).

## Testes

```sh
composer install
composer test
```

## Publicar uma nova versão

Ver [TAG.txt](./TAG.txt).

## Contato

**Autor:** Anderson Henrique — [anderson.h.silva@gmail.com](mailto:anderson.h.silva@gmail.com)
**Contribuições:** Edinaldo Santhiago / Kaique Bezerra
