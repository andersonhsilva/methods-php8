<?php

use Andersonhsilva\MethodsPhp\Methods;
use PHPUnit\Framework\TestCase;

/**
 * Compatível com PHPUnit 9.6, 10 e 11 (sem atributos, sem métodos removidos).
 */
class MethodsTest extends TestCase
{
    // ---------- valores ----------

    public function testDoubleBaseWithNullValue(): void
    {
        $this->assertNull(Methods::doubleBase(null));
    }

    public function testDoubleBaseWithValidValue(): void
    {
        $this->assertEquals(1234.56, Methods::doubleBase('R$ 1.234,56'));
        $this->assertEquals(1.00, Methods::doubleBase('1,000'));
        $this->assertEquals(-1234.56, Methods::doubleBase('R$ -1.234,56'));
    }

    public function testDoubleBaseWithDotDecimalAndThousands(): void
    {
        $this->assertEquals(2500.5, Methods::doubleBase('2500.50'));
        $this->assertEquals(1500.0, Methods::doubleBase('1.500'));
        $this->assertEquals(1500000.0, Methods::doubleBase('1.500.000'));
        $this->assertEquals(10.5, Methods::doubleBase('10%,5'));
    }

    public function testDoubleBaseWithInvalidValue(): void
    {
        $this->assertEquals(0.0, Methods::doubleBase('ABC'));
    }

    public function testPadLeftWithZeroes(): void
    {
        $this->assertEquals('000123', Methods::padLeftWithZeroes('123'));
        $this->assertEquals('000000', Methods::padLeftWithZeroes(''));
        $this->assertEquals('0123', Methods::padLeftWithZeroes('123', 4));
        $this->assertEquals('00000123', Methods::padLeftWithZeroes('123', 8));
    }

    public function testShowDouble(): void
    {
        $this->assertNull(Methods::showDouble(null));
        $this->assertEquals('R$ 1.234,56', Methods::showDouble(1234.56));
        $this->assertEquals('R$ -1.234,56', Methods::showDouble(-1234.56));
        $this->assertEquals('1.234,56', Methods::showDouble(1234.56, false));
    }

    public function testShowDoubleAsInt(): void
    {
        $this->assertEquals(1234, Methods::showDoubleAsInt(1234.5678));
        $this->assertEquals(0, Methods::showDoubleAsInt(0.123));
        $this->assertEquals(-2, Methods::showDoubleAsInt(-2.7));
    }

    public function testShowIntAsDouble(): void
    {
        $this->assertEquals(12.34, Methods::showIntAsDouble(1234));
        $this->assertEquals(0.12, Methods::showIntAsDouble(12));
        $this->assertEquals(0.05, Methods::showIntAsDouble(5));
        $this->assertEquals(-1.5, Methods::showIntAsDouble(-150));
    }

    public function testRoundUpAndDown(): void
    {
        $this->assertEquals(123.46, Methods::RoundUp(123.456, 2));
        $this->assertEquals(124.00, Methods::RoundUp(123.001, 0));
        $this->assertEquals(3.14, Methods::RoundUp(3.14, 2));      // erro de ponto flutuante corrigido
        $this->assertEquals(123.45, Methods::roundDown(123.456, 2));
        $this->assertEquals(123.00, Methods::roundDown(123.999, 0));
        $this->assertEquals(0.29, Methods::roundDown(0.29, 2));
    }

    // ---------- máscaras e datas ----------

    public function testMaskString(): void
    {
        $this->assertEquals('123-456', Methods::maskString('123456', '###-###'));
        $this->assertNull(Methods::maskString(null, '###-###'));
        $this->assertEquals('11.222.333/0001-81', Methods::maskString('11222333000181', '##.###.###/####-##'));
        $this->assertEquals('', Methods::mask('', '###'));
    }

    public function testMaskDate(): void
    {
        $this->assertEquals('01/01/2020', Methods::maskDate('2020-01-01', 'd/m/Y'));
        $this->assertNull(Methods::maskDate(null, 'd/m/Y'));
        $this->assertNull(Methods::maskDate('data-invalida', 'd/m/Y'));
        $this->assertNull(Methods::maskDate('  ', 'd/m/Y'));
    }

    public function testConvertDateToDbFormat(): void
    {
        $this->assertEquals('2020-01-01', Methods::convertDateToDbFormat('01/01/2020'));
        $this->assertNull(Methods::convertDateToDbFormat(null));
    }

    public function testAddPeriodToDate(): void
    {
        $this->assertEquals('2020-02-01', Methods::addPeriodToDate(1, 'month', '2020-01-01'));
        $this->assertEquals('2020-01-01', Methods::addPeriodToDate(0, 'month', '2020-01-01'));
        $this->assertEquals('nao-e-data', Methods::addPeriodToDate(1, 'month', 'nao-e-data'));
    }

    public function testLastDayOfMonth(): void
    {
        $this->assertEquals('2020-02-29', Methods::lastDayOfMonth('2020-02'));
        $this->assertEquals('2020-01-31', Methods::lastDayOfMonth('2020-01'));
        $this->assertEquals(date('Y-m-d'), Methods::lastDayOfMonth('invalido'));
    }

    public function testDifferences(): void
    {
        $this->assertEquals(23, Methods::differenceInYears('2000-01-01', '2023-09-06'));
        $this->assertEquals(0, Methods::differenceInYears('2000-06-10', '2001-06-09'));
        $this->assertEquals(-23, Methods::differenceInYears('2023-09-06', '2000-01-01'));
        $this->assertEquals(20, Methods::differenceInMonths('2023-01-01', '2024-09-06'));
        $this->assertEquals(30, Methods::differenceInDays('2023-01-01', '2023-01-31'));
        $this->assertEquals(0, Methods::differenceInDays('x', 'y'));
    }

    public function testFullDateDoesNotChangeGlobalTimezone(): void
    {
        $before = date_default_timezone_get();
        $text = Methods::getFullDateInBrazilianFormat('America/Recife', new DateTime('2024-01-05 12:00:00', new DateTimeZone('America/Recife')));
        $this->assertEquals('sexta-feira, 05 de janeiro de 2024', $text);
        $this->assertEquals($before, date_default_timezone_get());
    }

    // ---------- strings ----------

    public function testOnlyNumber(): void
    {
        $this->assertEquals('123456', Methods::onlyNumber('123-456abc'));
        $this->assertNull(Methods::onlyNumber('abc'));
        $this->assertNull(Methods::onlyNumber(null));
        $this->assertEquals('0', Methods::onlyNumber('0'));
    }

    public function testOnlyLettersAndNumbers(): void
    {
        $this->assertEquals('abc123', Methods::onlyLettersAndNumbers('abc-123'));
        $this->assertNull(Methods::onlyLettersAndNumbers('---'));
        $this->assertNull(Methods::onlyLettersAndNumbers(null));
    }

    public function testNames(): void
    {
        $this->assertEquals('John', Methods::onlyFirstName('John Doe'));
        $this->assertEquals('', Methods::onlyFirstName(''));
        $this->assertEquals('', Methods::onlyFirstName(null));
        $this->assertEquals('John Doe', Methods::onlyFirstAndSecondName('John Doe Smith'));
        $this->assertEquals('John', Methods::onlyFirstAndSecondName('John'));
        $this->assertEquals('John Doe', Methods::onlyFirstAndSecondName('  John   Doe  '));
    }

    public function testContains(): void
    {
        $this->assertTrue(Methods::contains('hello', 'hello world'));
        $this->assertFalse(Methods::contains('bye', 'hello world'));
    }

    public function testCleanStringChars(): void
    {
        $this->assertEquals('abc 123', Methods::cleanStringChars('abc-123!@#'));
        $this->assertEquals('Olá mundo  ação', Methods::cleanStringChars('Olá,mundo!!ação'));
    }

    public function testGetInitialsForAvatar(): void
    {
        $this->assertEquals('JD', Methods::getInitialsForAvatar('John Doe'));
        $this->assertEquals('JJ', Methods::getInitialsForAvatar('John'));
        $this->assertEquals('EA', Methods::getInitialsForAvatar('Éder  Álvares'));
        $this->assertEquals('', Methods::getInitialsForAvatar(''));
    }

    public function testSanitizeString(): void
    {
        $this->assertEquals('Ola__mundo__Como_vai_voce_', Methods::sanitizeString('Olá, mundo! Como vai você?'));
    }

    public function testAddNinthDigit(): void
    {
        $this->assertEquals('11998765432', Methods::addNinthDigit('1198765432'));
        $this->assertEquals('1132345678', Methods::addNinthDigit('1132345678'));
        $this->assertEquals('11998765432', Methods::addNinthDigit('11998765432'));
    }

    // ---------- validações ----------

    public function testValidateEmpty(): void
    {
        $this->expectException(\Exception::class);
        Methods::validateEmpty('Nome', '  ');
    }

    public function testValidateEmptyAcceptsZero(): void
    {
        Methods::validateEmpty('Quantidade', '0');
        $this->assertTrue(true);
    }

    public function testCpf(): void
    {
        $this->assertTrue(Methods::isCpfValid('123.456.789-09'));
        $this->assertTrue(Methods::isCpfValid('12345678909'));
        $this->assertFalse(Methods::isCpfValid('111.111.111-11'));   // passava antes da 3.3.0
        $this->assertFalse(Methods::isCpfValid('123.456.789-00'));
        $this->assertFalse(Methods::isCpfValid(null));
    }

    public function testValidateCpf(): void
    {
        $this->expectException(\Exception::class);
        Methods::validateCpf('12345678900');
    }

    public function testCnpj(): void
    {
        $this->assertTrue(Methods::isCnpjValid('11.222.333/0001-81'));
        $this->assertTrue(Methods::isCnpjValid('11222333000181'));
        $this->assertTrue(Methods::isCnpjValid('12.ABC.345/01DE-35'));  // CNPJ alfanumérico (exemplo da Receita)
        $this->assertTrue(Methods::isCnpjValid('12abc34501de35'));
        $this->assertFalse(Methods::isCnpjValid('12ABC34501DE36'));
        $this->assertFalse(Methods::isCnpjValid('00.000.000/0000-00'));
        $this->assertFalse(Methods::isCnpjValid('12345678000196'));
        $this->assertFalse(Methods::isCnpjValid('abc'));
    }

    public function testValidateCnpj(): void
    {
        $this->expectException(\Exception::class);
        Methods::validateCnpj('12345678000196');
    }

    public function testValidateCnpjWithTextOnlyThrowsExceptionNotTypeError(): void
    {
        $this->expectException(\Exception::class);
        Methods::validateCnpj('abc');
    }

    public function testValidateCpfCnpjAcceptsValid(): void
    {
        Methods::validateCpfCnpj('123.456.789-09');
        Methods::validateCpfCnpj('11.222.333/0001-81');
        Methods::validateCpfCnpj('12.ABC.345/01DE-35');
        Methods::validateCpfCnpj(null);
        Methods::validateCpfCnpj('');
        $this->assertTrue(true);
    }

    public function testValidateCpfCnpjRejectsInvalidCpf(): void
    {
        // antes da 3.3.0 esta função nunca validava (condição sempre falsa)
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('CPF inválido!');
        Methods::validateCpfCnpj('111.111.111-11');
    }

    public function testValidateCpfCnpjRejectsInvalidCnpj(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('CNPJ inválido!');
        Methods::validateCpfCnpj('11.222.333/0001-82');
    }

    public function testEmail(): void
    {
        $this->assertTrue(Methods::isEmailValid('user@domain.co'));
        $this->assertTrue(Methods::isEmailValid('nome.sobrenome@empresa.com.br'));
        $this->assertTrue(Methods::isEmailValid('user@site.online'));
        $this->assertFalse(Methods::isEmailValid('invalid-email@'));
        $this->assertFalse(Methods::isEmailValid('exemplo@dominiocom'));
        $this->assertFalse(Methods::isEmailValid(null));
    }

    public function testValidateEmail(): void
    {
        $this->expectException(\Exception::class);
        Methods::validateEmail('invalid-email');
    }

    // ---------- outros ----------

    public function testCurrentUrlRejectsMaliciousHost(): void
    {
        $backup = $_SERVER;
        $_SERVER['HTTPS'] = 'on';
        $_SERVER['HTTP_HOST'] = 'evil.com"><script>';
        $_SERVER['SERVER_NAME'] = 'site.com.br';
        $_SERVER['REQUEST_URI'] = "/pagina?x=1\r\nSet-Cookie: a";
        $this->assertEquals('https://site.com.br/pagina?x=1Set-Cookie: a', Methods::currentUrl());

        $_SERVER['HTTP_HOST'] = 'www.exemplo.com:8080';
        $_SERVER['REQUEST_URI'] = '/a/b';
        $this->assertEquals('https://www.exemplo.com:8080/a/b', Methods::currentUrl());
        $_SERVER = $backup;
    }

    public function testColors(): void
    {
        $this->assertEquals('255,87,51', Methods::convertHexToRgb('#FF5733'));
        $this->assertEquals('255,87,51,0.5', Methods::convertHexToRgb('#FF5733', 0.5));
        $this->assertEquals('255,87,51,1', Methods::convertHexToRgb('FF5733', true));
        $this->assertEquals('255,255,255', Methods::convertHexToRgb('#fff'));
        $this->assertEquals('azul', Methods::convertHexToRgb('azul'));
        $this->assertEquals('#ff5733', Methods::convertRgbToHex('255,87,51'));
        $this->assertEquals('#ffff00', Methods::convertRgbToHex('300, 255, 0'));
    }

    public function testGenerateVariation(): void
    {
        $parcelas = Methods::generateVariation(300, 5, 3);
        $this->assertCount(3, $parcelas);
        $this->assertEqualsWithDelta(300, array_sum($parcelas), 0.001);
        $this->expectException(\InvalidArgumentException::class);
        Methods::generateVariation(100, 5, 0);
    }

    public function testNumberInWords(): void
    {
        $this->assertEquals('mil, duzentos e trinta e quatro reais e cinquenta e seis centavos', Methods::numberInWords(1234.56));
        $this->assertEquals('dezessete reais', Methods::numberInWords('17,00'));
        $this->assertEquals('mil reais', Methods::numberInWords(1000));
        $this->assertEquals('duzentos e um mil reais', Methods::numberInWords(201000));
        $this->assertEquals('um milhão de reais', Methods::numberInWords(1000000));
        $this->assertEquals('cinquenta centavos', Methods::numberInWords(0.5));
        $this->assertEquals('menos dez reais', Methods::numberInWords(-10));
        $this->assertEquals('zero', Methods::numberInWords(0));
    }

    public function testGreeting(): void
    {
        $this->assertContains(Methods::greeting(), ['bom dia', 'boa tarde', 'boa noite']);
    }
}
