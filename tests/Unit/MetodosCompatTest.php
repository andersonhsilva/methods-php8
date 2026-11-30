<?php

use Andersonhsilva\MetodosPhp\Metodos;
use PHPUnit\Framework\TestCase;

/**
 * Camada de compatibilidade (PROVISÓRIA) com o pacote antigo metodos-php 2.16.
 * Garante que os métodos usados pelos sistemas existem e devolvem o MESMO resultado de antes —
 * inclusive onde o comportamento antigo tem defeito conhecido.
 */
class MetodosCompatTest extends TestCase
{
    public function testMetodosUsadosPelosSistemasExistem(): void
    {
        $usados = [
            'adiciona_9_digito', 'converte_data_bd', 'dataExtensoBR', 'diferenca_dias', 'double_base',
            'exibir_double', 'exibir_double_format_int', 'exibir_int_format_double', 'incluir_em_data',
            'letras_maiusculas', 'letras_menusculas', 'limpa_string_chars', 'mascara_data', 'mascara_string',
            'round_down', 'round_up', 'saudacao', 'somente_letras_numero', 'somente_nome_sobrenome',
            'somente_numero', 'ultimo_dia_mes', 'validar_cnpj', 'validar_cpf', 'validar_cpf_cnpj',
            'validar_email', 'validar_vazio', 'zero_esquerda', 'extenso', 'iniciais_para_avatar',
            'somente_primeiro_nome', 'contains', 'url_atual', 'diferenca_anos', 'diferenca_meses',
            'gera_variacao', 'converte_cores_hex_rgb', 'converte_cores_rgb_hex', 'sanitizeString',
            'imagem_thumbnails', 'cnpjRandom', 'cpfRandom',
        ];
        foreach ($usados as $metodo) {
            $this->assertTrue(method_exists(Metodos::class, $metodo), "Metodos::$metodo não existe");
        }
    }

    public function testResultadosIguaisAoPacoteAntigo(): void
    {
        $this->assertSame(2500.0, Metodos::double_base('R$ 2.500,00'));
        $this->assertNull(Metodos::double_base(null));
        $this->assertSame('2.500,00', Metodos::exibir_double(2500));
        $this->assertNull(Metodos::exibir_double(null));
        $this->assertSame(250050, Metodos::exibir_double_format_int(2500.5));
        $this->assertSame(25.0, Metodos::exibir_int_format_double(2500));
        $this->assertSame('000123', Metodos::zero_esquerda('123'));
        $this->assertSame('123.456.789-09', Metodos::mascara_string('12345678909', '###.###.###-##'));
        $this->assertSame('06/09/2024', Metodos::mascara_data('2024-09-06', 'd/m/Y'));
        $this->assertSame('2024-09-06', Metodos::converte_data_bd('06/09/2024'));
        $this->assertSame('2024-10-06', Metodos::incluir_em_data('+1', 'month', '2024-09-06'));
        $this->assertSame('29', Metodos::ultimo_dia_mes('2024-02'));
        $this->assertSame('12345678909', Metodos::somente_numero('123.456.789-09'));
        $this->assertNull(Metodos::somente_numero('abc'));
        $this->assertSame('João da', Metodos::somente_nome_sobrenome('João da Silva'));
        $this->assertSame('ABC', Metodos::letras_maiusculas('abc'));
        $this->assertSame('11998765432', Metodos::adiciona_9_digito('1198765432'));
        // comportamento antigo mantido de propósito ("um mil"); a classe nova escreve "mil"
        $this->assertSame('um mil, duzentos e trinta e quatro reais e cinquenta e seis centavos', Metodos::extenso(1234.56));
    }

    public function testValidacoesComMensagensAntigas(): void
    {
        Metodos::validar_cpf('123.456.789-09');
        Metodos::validar_cnpj('11.222.333/0001-81');
        Metodos::validar_email('nome@empresa.com.br');
        try {
            Metodos::validar_cpf('123.456.789-00');
            $this->fail('CPF inválido deveria lançar exceção');
        } catch (\Exception $e) {
            $this->assertSame('O CPF informado está inválido!', $e->getMessage());
        }
    }
}
