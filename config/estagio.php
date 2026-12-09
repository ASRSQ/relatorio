<?php

return [
    'calendario_banco' => env('CALENDARIO_ESTAGIO_SQLITE'),
    // Dados institucionais presentes no modelo KAUAN.odt fornecido pela escola.
    // O aluno pode conferir e corrigir esses dados para o próprio relatório.
    'escola' => [
        'nome' => 'EEEP Monsenhor Luis Ximenes Freire',
        'endereco' => 'Rua Melquiades Mourão',
        'numero' => '2194',
        'bairro' => 'Boa Vida',
        'cidade' => 'Santa Quitéria - Ceará',
        'telefone' => '(88) 3628-0241',
        'email' => 'eeepmlxf@seduc.ce.gov.br',
    ],
];

