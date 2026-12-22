<?php

namespace Hadder\NfseNacional\Danfse\Traits;

use Hadder\NfseNacional\Danfse\Pdf;

/**
 * Bloco "Informações Complementares" — NT-008 §2.1.12 e §2.4.5.
 *
 * Nó XML: NFSe/infNFSe/DPS/infDPS (vários filhos compostos)
 *
 * Layout:
 *   L1 (alt 6,4mm): [INFORMAÇÕES COMPLEMENTARES] título full-width (cinza)
 *   L2 (expande até $yBottom): textBox multi-linha com os fragmentos na ordem
 *       da NT-008 §2.4.5, um por linha:
 *         Inf. Cont.: ...
 *         Inf. Obra - Cód. Obra: ... | Inf. Obra - CIB: ... | Inf. Obra - CEP: ... (NT-008 v1.03)
 *         Insc. Imob.: ...
 *         Cod. Evt.: ...
 *         Inf. A. T. Mun.: ...
 *         Totais Aproximados dos Tributos cfe. Lei nº 12.741/2012:
 *           Federais: R$ ... ou %; Estaduais: R$ ... ou %; Municipais: R$ ... ou %  (o totTrib da DPS)
 *         ou, com o pTotTribSN: Alíquota no Simples Nacional: ...% (NT-008 v1.03)
 */
trait TraitInfoComplementares
{
    protected function blocoInfoComplementares(float $xIni, float $yIni, float $yBottom): float
    {
        $larguraTotal = $this->maxW - 2 * $this->margesq;
        $altTitulo = 6.4;

        // ----- L1: Título full-width cinza -----
        $this->desenharTituloBlocoCampo($xIni, $yIni, $larguraTotal, $altTitulo,
            'INFORMAÇÕES COMPLEMENTARES');

        // ----- L2: textBox expandindo até o fundo da moldura -----
        $texto = $this->montarTextoComplementar();
        $yTexto = $yIni + $altTitulo + 0.6;
        $altTexto = max(8.0, $yBottom - $yTexto - 0.6);

        $this->pdf->SetFont(Pdf::FONT_CONTEUDO, '', 7);
        $this->pdf->textBox(
            $xIni + 0.6,
            $yTexto,
            $larguraTotal - 1.2,
            $altTexto,
            $texto,
            'L',
            'T'
        );

        return $yBottom;
    }

    /**
     * Monta o texto das informações complementares, na ordem fixa da NT-008
     * §2.4.5, um fragmento por linha. A NT sugere separá-los por pipes ( | ),
     * mas o DANFSe gerado pelo Portal Nacional usa quebra de linha, e é esse o
     * comportamento seguido aqui. Fragmentos sem dados são omitidos, exceto a
     * linha de Totais Aproximados (Lei 12.741/2012), sempre presente.
     */
    private function montarTextoComplementar(): string
    {
        $linhas = [];

        $infoCompl = $this->getTag($this->infDPS, 'xInfComp', '');
        if ($infoCompl !== '') {
            $linhas[] = 'Inf. Cont.: ' . $infoCompl;
        }

        // Grupo de Obra (NT-008 v1.03, nota 9): cada informação do grupo serv/obra é impressa como
        // "Inf. Obra - <campo>: <conteúdo>" (cObra, cCIB ou o endereço, choice do XSD), numa só linha.
        $obraInfo = $this->montarInfObra();
        if ($obraInfo !== '') {
            $linhas[] = $obraInfo;
        }

        $imovel = $this->extrairValor($this->infDPS, 'serv/obra/inscImobFisc', '');
        if ($imovel !== '') {
            $linhas[] = 'Insc. Imob.: ' . $imovel;
        }

        // Grupo de Evento (NT-008 nota 9): apenas o idAtvEvt é previsto. Quando o
        // evento é identificado pelo endereço (a outra opção do <xs:choice>), não
        // há linha de evento nas informações complementares.
        $evento = $this->extrairValor($this->infDPS, 'serv/atvEvento/idAtvEvt', '');
        if ($evento !== '') {
            $linhas[] = 'Cod. Evt.: ' . $evento;
        }

        $infMun = $this->extrairValor($this->infDPS, 'serv/infoCompl/infATMun', '');
        if ($infMun !== '') {
            $linhas[] = 'Inf. A. T. Mun.: ' . $infMun;
        }

        // Totais aproximados dos tributos (NT-008 v1.03, nota 12): linha obrigatória, sempre a última
        $linhas[] = $this->montarTotaisAproximados();

        return implode("\n", $linhas);
    }

    /**
     * Linha obrigatória dos tributos aproximados (NT-008 v1.03, nota 12 e Anexo I). Ela reproduz o que o emitente
     * informou no grupo infDPS/valores/trib/totTrib da DPS, que é um choice no XSD:
     *   - pTotTribSN: "Alíquota no Simples Nacional: x%";
     *   - vTotTrib (vTotTribFed, vTotTribEst, vTotTribMun): "Totais Aproximados ...: Federais: R$ x; ...";
     *   - pTotTrib (pTotTribFed, pTotTribEst, pTotTribMun): "Totais Aproximados ...: Federais: x%; ...";
     *   - indTotTrib = 0 (não informa valor estimado, caso do MEI) ou sem o grupo: traço em cada esfera (nota 14).
     * Os valores não são calculados a partir dos tributos da nota (retenções, IBS/CBS etc.).
     */
    private function montarTotaisAproximados(): string
    {
        $totTrib = $this->getChild($this->getChild($this->valores, 'trib'), 'totTrib');

        $pTotTribSN = $this->getTag($totTrib, 'pTotTribSN', '');
        if ($pTotTribSN !== '') {
            return 'Alíquota no Simples Nacional: ' . number_format((float) $pTotTribSN, 2, ',', '.') . '%';
        }

        $vTotTrib = $this->getChild($totTrib, 'vTotTrib');
        $pTotTrib = $this->getChild($totTrib, 'pTotTrib');
        $partes = [];
        foreach (['Fed' => 'Federais', 'Est' => 'Estaduais', 'Mun' => 'Municipais'] as $esfera => $rotulo) {
            $valor = '-';
            if ($vTotTrib) {
                $tag = $this->getTag($vTotTrib, 'vTotTrib' . $esfera, '');
                $valor = $tag !== '' ? 'R$ ' . number_format((float) $tag, 2, ',', '.') : '-';
            } elseif ($pTotTrib) {
                $tag = $this->getTag($pTotTrib, 'pTotTrib' . $esfera, '');
                $valor = $tag !== '' ? number_format((float) $tag, 2, ',', '.') . '%' : '-';
            }
            $partes[] = "{$rotulo}: {$valor}";
        }

        return 'Totais Aproximados dos Tributos cfe. Lei nº 12.741/2012: ' . implode('; ', $partes);
    }

    /**
     * Fragmento "Inf. Obra - ..." (NT-008 v1.03, nota 9), com as partes separadas por " | ".
     * O inscImobFisc fica de fora: ele tem o fragmento próprio "Insc. Imob.:".
     */
    private function montarInfObra(): string
    {
        $obra = $this->getChild($this->serv, 'obra');
        if (!$obra) {
            return '';
        }
        $partes = [];
        $cObra = $this->getTag($obra, 'cObra', '');
        if ($cObra !== '') {
            $partes[] = 'Inf. Obra - Cód. Obra: ' . $cObra;
        }
        $cCIB = $this->getTag($obra, 'cCIB', '');
        if ($cCIB !== '') {
            $partes[] = 'Inf. Obra - CIB: ' . $cCIB;
        }
        $end = $this->getChild($obra, 'end');
        if ($end) {
            $rotulos = [
                'CEP'      => 'CEP',
                'cEndPost' => 'CEP Ext.',
                'xLgr'     => 'Logradouro',
                'nro'      => 'Número',
                'xCpl'     => 'Complemento',
                'xBairro'  => 'Bairro',
            ];
            foreach ($rotulos as $tag => $rotulo) {
                $valor = $this->getTag($end, $tag, '');
                if ($valor !== '') {
                    $partes[] = "Inf. Obra - {$rotulo}: " . ($tag === 'CEP' ? $this->formatarCEP($valor) : $valor);
                }
            }
        }
        return implode(' | ', $partes);
    }
}
