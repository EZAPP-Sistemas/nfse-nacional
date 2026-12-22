<?php

namespace Hadder\NfseNacional\Danfse\Traits;

/**
 * Bloco "Simples Nacional" — NT-008 v1.03 §2.1.11, §2.3.3 e §2.4.5 (notas 5 e 6).
 *
 * Nós XML: NFSe/infNFSe/IBSCBS/valores (vReceitaBrutaSN) e NFSe/infNFSe/IBSCBS/totCIBS/gTribSN
 * (pIBSSN, vIBSSN, pCBSSN, vCBSSN), calculados pela administração tributária.
 *
 * Layout em 2 linhas de 6,4mm:
 *   L1: [SIMPLES NACIONAL cinza] | Receita Bruta no Simples Nacional
 *   L2: Alíq. Total do IBS no SN | Valor Apurado do IBS no SN | Alíq. da CBS no SN | Valor Apurado da CBS no SN
 *
 * Supressões:
 *   - nota 5 / §2.3.3: o bloco inteiro, para o prestador Não Optante (opSimpNac = 1) ou sem opSimpNac;
 *   - nota 6: a L2, quando todos os campos dela estiverem vazios no XML.
 * Quando suprimido, retorna o próprio $yIni (o chamador não desenha separador).
 */
trait TraitSimplesNacional
{
    protected function blocoSimplesNacional(float $xIni, float $yIni): float
    {
        $regTribEmit  = $this->getChild($this->emit,  'regTrib');
        $regTribPrest = $this->getChild($this->prest, 'regTrib');
        $opSimpNac = $this->getTag($regTribEmit, 'opSimpNac', '')
                     ?: $this->getTag($regTribPrest, 'opSimpNac', '');
        if ($opSimpNac === '' || $opSimpNac === '1') {
            return $yIni;
        }

        $larguraTotal = $this->maxW - 2 * $this->margesq;
        $altLinha = 6.4;
        $colQuarta = $larguraTotal / 4;

        $ibsValores = $this->getChild($this->ibscbsNFSe, 'valores');
        $gTribSN    = $this->getChild($this->getChild($this->ibscbsNFSe, 'totCIBS'), 'gTribSN');

        // ----- L1: TÍTULO cinza | Receita Bruta no Simples Nacional -----
        $this->desenharTituloBlocoCampo($xIni, $yIni, $colQuarta, $altLinha, 'SIMPLES NACIONAL');
        $this->desenharCelula($xIni + $colQuarta, $yIni, $colQuarta, $altLinha,
            'Receita Bruta no Simples Nacional',
            $this->formatar($this->getTag($ibsValores, 'vReceitaBrutaSN', ''), 'moeda'));
        $y = $yIni + $altLinha;

        // ----- L2: IBS e CBS do Simples Nacional (nota 6: suprime se todos vazios) -----
        if (!$this->todosVazios($gTribSN, ['pIBSSN', 'vIBSSN', 'pCBSSN', 'vCBSSN'])) {
            $this->desenharCelula($xIni, $y, $colQuarta, $altLinha,
                'Alíq. Total do IBS no Simples Nacional',
                $this->formatar($this->getTag($gTribSN, 'pIBSSN', ''), 'percent'));
            $this->desenharCelula($xIni + $colQuarta, $y, $colQuarta, $altLinha,
                'Valor Apurado do IBS no Simples Nacional',
                $this->formatar($this->getTag($gTribSN, 'vIBSSN', ''), 'moeda'));
            $this->desenharCelula($xIni + 2 * $colQuarta, $y, $colQuarta, $altLinha,
                'Alíq. da CBS no Simples Nacional',
                $this->formatar($this->getTag($gTribSN, 'pCBSSN', ''), 'percent'));
            $this->desenharCelula($xIni + 3 * $colQuarta, $y, $colQuarta, $altLinha,
                'Valor Apurado da CBS no Simples Nacional',
                $this->formatar($this->getTag($gTribSN, 'vCBSSN', ''), 'moeda'));
            $y += $altLinha;
        }

        return $y;
    }
}
