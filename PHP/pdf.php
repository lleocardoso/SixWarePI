<?php
// Gerador de PDF mínimo, sem dependências externas.
// Usa as fontes padrão Helvetica / Helvetica-Bold (WinAnsi) e coordenadas em pontos,
// com a origem no canto SUPERIOR esquerdo da página (A4).

const PDF_LARGURA_HELVETICA = [278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584,761,556,0,222,556,333,1000,556,556,333,1000,667,333,1000,0,611,0,0,222,222,333,333,350,556,1000,333,1000,500,333,944,0,500,667,278,333,556,556,556,556,260,556,333,737,370,556,584,333,737,333,400,584,333,333,333,556,537,278,333,333,365,556,834,834,834,611,667,667,667,667,667,667,1000,722,667,667,667,667,278,278,278,278,722,722,778,778,778,778,778,584,778,722,722,722,722,667,667,611,556,556,556,556,556,556,889,500,556,556,556,556,278,278,278,278,556,556,556,556,556,556,556,584,611,556,556,556,556,500,556,500];
const PDF_LARGURA_HELVETICA_NEGRITO = [278,333,474,556,556,889,722,238,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,333,333,584,584,584,611,975,722,722,722,722,667,611,778,722,278,556,722,611,833,722,778,667,778,722,667,611,722,667,944,667,667,611,333,278,333,584,556,333,556,611,556,611,556,333,611,611,278,278,556,278,889,611,611,611,611,389,556,333,611,556,778,556,556,500,389,280,389,584,761,556,0,278,556,500,1000,556,556,333,1000,667,333,1000,0,611,0,0,278,278,500,500,350,556,1000,333,1000,556,333,944,0,500,667,278,333,556,556,556,556,280,556,333,737,370,556,584,333,737,333,400,584,333,333,333,611,556,278,333,333,365,556,834,834,834,611,722,722,722,722,722,722,1000,722,667,667,667,667,278,278,278,278,722,722,778,778,778,778,778,584,778,722,722,722,722,667,667,611,556,556,556,556,556,556,889,556,556,556,556,556,278,278,278,278,611,611,611,611,611,611,611,584,611,611,611,611,611,556,611,556];

class Pdf
{
    const LARGURA = 595.28;
    const ALTURA = 841.89;

    private $paginas = [];
    private $atual = -1;
    private $fonte = 'F1';
    private $tamanho = 10;
    private $titulo = '';

    public function __construct($titulo = '')
    {
        $this->titulo = $titulo;
    }

    public function novaPagina()
    {
        $this->paginas[] = '';
        $this->atual = count($this->paginas) - 1;
        $this->fonte('normal', $this->tamanho);
    }

    public function totalPaginas()
    {
        return count($this->paginas);
    }

    public function irParaPagina($indice)
    {
        $this->atual = $indice;
    }

    public function fonte($estilo, $tamanho)
    {
        $this->fonte = $estilo === 'negrito' ? 'F2' : 'F1';
        $this->tamanho = $tamanho;
        $this->escrever(sprintf('BT /%s %.2F Tf ET', $this->fonte, $tamanho));
    }

    public function corPreenchimento($r, $g, $b)
    {
        $this->escrever(sprintf('%.3F %.3F %.3F rg', $r / 255, $g / 255, $b / 255));
    }

    public function corLinha($r, $g, $b)
    {
        $this->escrever(sprintf('%.3F %.3F %.3F RG', $r / 255, $g / 255, $b / 255));
    }

    public function retangulo($x, $y, $largura, $altura, $modo = 'f')
    {
        $this->escrever(sprintf('%.2F %.2F %.2F %.2F re %s', $x, self::ALTURA - $y - $altura, $largura, $altura, $modo));
    }

    public function linha($x1, $y1, $x2, $y2, $espessura = 0.6)
    {
        $this->escrever(sprintf('%.2F w %.2F %.2F m %.2F %.2F l S', $espessura, $x1, self::ALTURA - $y1, $x2, self::ALTURA - $y2));
    }

    // $y é a linha de base do texto
    public function texto($x, $y, $texto, $alinhamento = 'esquerda', $largura = 0)
    {
        $bruto = $this->codificar($texto);
        $medida = $this->medirBruto($bruto);
        if ($alinhamento === 'direita') {
            $x += $largura - $medida;
        } elseif ($alinhamento === 'centro') {
            $x += ($largura - $medida) / 2;
        }
        $this->escrever(sprintf('BT /%s %.2F Tf %.2F %.2F Td (%s) Tj ET', $this->fonte, $this->tamanho, $x, self::ALTURA - $y, $this->escapar($bruto)));
    }

    public function larguraTexto($texto)
    {
        return $this->medirBruto($this->codificar($texto));
    }

    // Quebra o texto em linhas que cabem na largura informada
    public function quebrarLinhas($texto, $largura)
    {
        $palavras = preg_split('/\s+/u', trim((string) $texto));
        $linhas = [];
        $atual = '';
        foreach ($palavras as $palavra) {
            $teste = $atual === '' ? $palavra : $atual . ' ' . $palavra;
            if ($atual !== '' && $this->larguraTexto($teste) > $largura) {
                $linhas[] = $atual;
                $atual = $palavra;
            } else {
                $atual = $teste;
            }
        }
        if ($atual !== '') {
            $linhas[] = $atual;
        }
        return $linhas ?: [''];
    }

    // Corta o texto com reticências para caber na largura
    public function encurtar($texto, $largura)
    {
        if ($this->larguraTexto($texto) <= $largura) {
            return $texto;
        }
        while (mb_strlen($texto) > 1 && $this->larguraTexto($texto . '...') > $largura) {
            $texto = mb_substr($texto, 0, -1);
        }
        return rtrim($texto) . '...';
    }

    public function gerar()
    {
        $objetos = [];
        $objetos[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objetos[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objetos[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objetos[5] = '<< /Title (' . $this->escapar($this->codificar($this->titulo)) . ') /Producer (LAVRA) /CreationDate (D:' . date('YmdHis') . ') >>';

        $filhos = [];
        $proximo = 6;
        foreach ($this->paginas as $conteudo) {
            $idPagina = $proximo++;
            $idConteudo = $proximo++;
            $filhos[] = $idPagina . ' 0 R';
            $objetos[$idPagina] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                self::LARGURA,
                self::ALTURA,
                $idConteudo
            );
            if (function_exists('gzcompress')) {
                $dados = gzcompress($conteudo);
                $objetos[$idConteudo] = '<< /Length ' . strlen($dados) . " /Filter /FlateDecode >>\nstream\n" . $dados . "\nendstream";
            } else {
                $objetos[$idConteudo] = '<< /Length ' . strlen($conteudo) . " >>\nstream\n" . $conteudo . "\nendstream";
            }
        }
        $objetos[2] = '<< /Type /Pages /Kids [' . implode(' ', $filhos) . '] /Count ' . count($filhos) . ' >>';
        ksort($objetos);

        $saida = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $posicoes = [];
        foreach ($objetos as $id => $corpo) {
            $posicoes[$id] = strlen($saida);
            $saida .= $id . " 0 obj\n" . $corpo . "\nendobj\n";
        }
        $inicioXref = strlen($saida);
        $total = max(array_keys($objetos)) + 1;
        $saida .= "xref\n0 " . $total . "\n0000000000 65535 f \n";
        for ($i = 1; $i < $total; $i++) {
            $saida .= isset($posicoes[$i]) ? sprintf("%010d 00000 n \n", $posicoes[$i]) : "0000000000 65535 f \n";
        }
        $saida .= "trailer\n<< /Size " . $total . " /Root 1 0 R /Info 5 0 R >>\nstartxref\n" . $inicioXref . "\n%%EOF";
        return $saida;
    }

    private function escrever($comando)
    {
        $this->paginas[$this->atual] .= $comando . "\n";
    }

    private function codificar($texto)
    {
        $convertido = @mb_convert_encoding((string) $texto, 'Windows-1252', 'UTF-8');
        return $convertido === false ? '' : $convertido;
    }

    private function escapar($bruto)
    {
        return strtr($bruto, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '', "\n" => ' ']);
    }

    private function medirBruto($bruto)
    {
        $tabela = $this->fonte === 'F2' ? PDF_LARGURA_HELVETICA_NEGRITO : PDF_LARGURA_HELVETICA;
        $total = 0;
        $tamanho = strlen($bruto);
        for ($i = 0; $i < $tamanho; $i++) {
            $codigo = ord($bruto[$i]);
            $total += $codigo >= 32 ? ($tabela[$codigo - 32] ?: 556) : 0;
        }
        return $total * $this->tamanho / 1000;
    }
}
