<?php defined('BASEPATH') or exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| Catálogo clínico: regiões do corpo e as fichas de cada região
|--------------------------------------------------------------------------
|
| Montado a partir das fichas da fisioterapeuta da clínica (FICHA DE AVALIAÇÃO | ORTO/OMBRO, COTOVELO, PUNHO, LOMBAR,
| QUADRIL, JOELHO, TORNOZELO e a FICHA DE DOR). As regiões marcadas no bonequinho abrem, no Exame físico, a ficha da
| região (um bloco por área e lado). A Ficha de Dor não depende de região: é marcada à parte ("manual" => true).
| Na evolução, o que foi marcado na avaliação vem marcado de novo, para reavaliar na sessão.
|
| - regions: regiões clicáveis do bonequinho. "area" liga a região à ficha; "side" é o lado do paciente
|   (d = direito, e = esquerdo, null = linha média).
| - areas: a ficha de cada área.
|     label          nome exibido.
|     source         de qual ficha veio (só informativo).
|     quadrant       upper (membro superior/cervical) ou lower (membro inferior/lombar): mostra a força por miótomo.
|     neuro_sensory  true: mostra também a sensibilidade por dermátomo (só a ficha lombar tem).
|     manual         true: ficha marcada à parte, sem região do bonequinho (Ficha de Dor).
|     groups         seções da ficha, na ordem. Cada uma tem "label", "type" e "items" [id => nome]:
|                      tests     resultado Negativo / Positivo / Não realizado;
|                      movements resultado Sem alteração / Com dor / Limitado / Com dor e limitado / Não realizado;
|                      choice    uma opção da lista "options" (ex.: padrão temporal da dor);
|                      sensation Normal / Diminuída / Aumentada / Ausente;
|                      notes     texto livre.
|                    Um item pode ser ['label' => ..., 'type' => 'measure', 'unit' => ...] (valor anotado, ex.:
|                    dinamometria em kgf) ou ['label' => ..., 'type' => 'grade'] (força 0 a 5).
|                    "hint" (opcional) aparece embaixo do título da seção.
|     questionnaires [id => nome]. Com perguntas cadastradas em clinical_questionnaires.php, ganha "Responder".
|
| Ids (chaves) ficam salvos no prontuário: não renomeie um id que já foi usado, só acrescente ou mude o nome exibido.
| Coluna cervical e torácica não vieram nas fichas: continuam com a lista inicial.
|
*/

// Padrão temporal da dor (fichas de ombro, cotovelo e punho).
$pain_pattern = [
    'label' => 'Padrão temporal da dor',
    'type' => 'choice',
    'items' => ['padrao_temporal' => 'Padrão temporal da dor'],
    'options' => [
        'continua' => 'Contínua / estável / constante',
        'ritmada' => 'Ritmada / periódica / intermitente',
        'breve' => 'Breve / momentânea / transitória',
    ],
];

// Teste provocativo neural excludente (fichas de ombro e punho).
$neural_upper = [
    'label' => 'Teste provocativo neural excludente',
    'type' => 'tests',
    'items' => [
        'tensao_neural_mediano' => 'Teste de tensão neural do nervo mediano',
        'tracao' => 'Tração',
        'distracao' => 'Distração',
        'spurling' => 'Spurling',
        'arm_squeeze' => 'Arm squeeze test',
    ],
];

// Força, amplitude e qualidade do movimento (fichas lombar e de dor).
$movement_notes = [
    'label' => 'Força, amplitude e qualidade do movimento',
    'type' => 'notes',
    'items' => [
        'forca_muscular' => 'Força muscular',
        'amplitude_movimento' => 'Amplitude de movimento',
        'qualidade_movimento' => 'Qualidade do movimento, hesitação, evitação, estratégia de proteção',
    ],
];

$config['clinical_catalog'] = [
    'regions' => [
        'cabeca' => ['label' => 'Cabeça', 'area' => null, 'side' => null],
        'cervical' => ['label' => 'Pescoço (coluna cervical)', 'area' => 'cervical', 'side' => null],
        'torax' => ['label' => 'Tórax', 'area' => null, 'side' => null],
        'abdome' => ['label' => 'Abdome', 'area' => null, 'side' => null],
        'coluna_toracica' => ['label' => 'Coluna torácica', 'area' => 'toracica', 'side' => null],
        'coluna_lombar' => ['label' => 'Coluna lombar', 'area' => 'lombar', 'side' => null],
        'ombro_d' => ['label' => 'Ombro direito', 'area' => 'ombro', 'side' => 'd'],
        'ombro_e' => ['label' => 'Ombro esquerdo', 'area' => 'ombro', 'side' => 'e'],
        'braco_d' => ['label' => 'Braço direito', 'area' => 'ombro', 'side' => 'd'],
        'braco_e' => ['label' => 'Braço esquerdo', 'area' => 'ombro', 'side' => 'e'],
        'cotovelo_d' => ['label' => 'Cotovelo direito', 'area' => 'cotovelo', 'side' => 'd'],
        'cotovelo_e' => ['label' => 'Cotovelo esquerdo', 'area' => 'cotovelo', 'side' => 'e'],
        'antebraco_d' => ['label' => 'Antebraço direito', 'area' => 'cotovelo', 'side' => 'd'],
        'antebraco_e' => ['label' => 'Antebraço esquerdo', 'area' => 'cotovelo', 'side' => 'e'],
        'punho_mao_d' => ['label' => 'Punho e mão direitos', 'area' => 'punho_mao', 'side' => 'd'],
        'punho_mao_e' => ['label' => 'Punho e mão esquerdos', 'area' => 'punho_mao', 'side' => 'e'],
        'quadril_d' => ['label' => 'Quadril direito', 'area' => 'quadril', 'side' => 'd'],
        'quadril_e' => ['label' => 'Quadril esquerdo', 'area' => 'quadril', 'side' => 'e'],
        'coxa_d' => ['label' => 'Coxa direita', 'area' => 'quadril', 'side' => 'd'],
        'coxa_e' => ['label' => 'Coxa esquerda', 'area' => 'quadril', 'side' => 'e'],
        'joelho_d' => ['label' => 'Joelho direito', 'area' => 'joelho', 'side' => 'd'],
        'joelho_e' => ['label' => 'Joelho esquerdo', 'area' => 'joelho', 'side' => 'e'],
        'perna_d' => ['label' => 'Perna direita', 'area' => 'joelho', 'side' => 'd'],
        'perna_e' => ['label' => 'Perna esquerda', 'area' => 'joelho', 'side' => 'e'],
        'tornozelo_pe_d' => ['label' => 'Tornozelo e pé direitos', 'area' => 'tornozelo_pe', 'side' => 'd'],
        'tornozelo_pe_e' => ['label' => 'Tornozelo e pé esquerdos', 'area' => 'tornozelo_pe', 'side' => 'e'],
    ],

    'areas' => [
        'dor' => [
            'label' => 'Ficha de Dor',
            'source' => 'FICHA DE AVALIAÇÃO | DOR',
            'manual' => true,
            'quadrant' => null,
            'groups' => [
                [
                    'label' => 'Dor',
                    'type' => 'notes',
                    'items' => [
                        'dor_voltaria' => 'Se a dor cessar hoje, o que você voltaria a fazer?',
                        'dor_tempo' => 'Sente essa dor há quanto tempo?',
                        'dor_inicio' => 'Como iniciou?',
                        'dor_deixou_fazer' => 'Deixou de fazer algo por causa da dor? O quê?',
                        'dor_piora' => 'Fator de piora',
                        'dor_melhora' => 'Fator de melhora',
                        'dor_tratamentos' => 'Tentativas de tratamento prévias',
                        'dor_contexto' => 'Contexto de piora ou melhora',
                    ],
                ],
                $movement_notes,
                [
                    'label' => 'Sensibilidade',
                    'type' => 'sensation',
                    'items' => [
                        'sens_termica' => 'Térmica',
                        'sens_tatil' => 'Tátil',
                        'sens_dolorosa' => 'Dolorosa',
                    ],
                ],
            ],
            'questionnaires' => ['dn4' => 'DN4', 'lanss' => 'LANSS'],
        ],
        'cervical' => [
            'label' => 'Coluna cervical',
            'source' => 'Lista inicial (não veio nas fichas)',
            'quadrant' => 'upper',
            'groups' => [
                [
                    'label' => 'Testes especiais',
                    'type' => 'tests',
                    'items' => [
                        'spurling' => 'Teste de Spurling',
                        'distracao_cervical' => 'Teste de distração cervical',
                        'ultt' => 'Teste de tensão neural do membro superior (ULTT)',
                        'flexao_rotacao' => 'Teste de flexão-rotação cervical',
                    ],
                ],
            ],
            'questionnaires' => ['ndi' => 'Neck Disability Index (NDI)'],
        ],
        'toracica' => [
            'label' => 'Coluna torácica',
            'source' => 'Lista inicial (não veio nas fichas)',
            'quadrant' => null,
            'groups' => [['label' => 'Testes especiais', 'type' => 'tests', 'items' => ['adams' => 'Teste de Adams']]],
            'questionnaires' => [],
        ],
        'lombar' => [
            'label' => 'Coluna lombar',
            'source' => 'FICHA DE AVALIAÇÃO | ORTO/LOMBAR',
            'quadrant' => 'lower',
            'neuro_sensory' => true,
            'groups' => [
                [
                    'label' => 'Avaliação motora ativa',
                    'type' => 'movements',
                    'items' => [
                        'flexao' => 'Flexão',
                        'extensao' => 'Extensão',
                        'lateralizacao_e' => 'Lateralização esquerda',
                        'lateralizacao_d' => 'Lateralização direita',
                        'rotacao_d' => 'Rotação direita',
                        'rotacao_e' => 'Rotação esquerda',
                        'rotacao_e_flexao' => 'Rotação E + flexão',
                        'rotacao_d_flexao' => 'Rotação D + flexão',
                        'rotacao_e_extensao' => 'Rotação E + extensão',
                        'rotacao_d_extensao' => 'Rotação D + extensão',
                    ],
                ],
                [
                    'label' => 'Teste provocativo neural',
                    'type' => 'tests',
                    'items' => [
                        'lasegue' => 'Lasègue (positivo: dor irradiada entre 30° e 70° de ADM)',
                        'nervo_femoral' =>
                            'Teste do nervo femoral (positivo: dor, formigamento ou dormência na coxa ou glúteo)',
                        'slump' => 'Slump test (positivo: dor, dormência ou formigamento)',
                    ],
                ],
                $movement_notes,
            ],
            'questionnaires' => [
                'fabq' => 'FABQ',
                'oswestry' => 'ODI (Oswestry)',
                'start_back' => 'STarT Back (SBST-Brasil)',
            ],
        ],
        'ombro' => [
            'label' => 'Ombro',
            'source' => 'FICHA DE AVALIAÇÃO | ORTO/OMBRO',
            'quadrant' => 'upper',
            'groups' => [
                $pain_pattern,
                $neural_upper,
                [
                    'label' => 'Testes especiais',
                    'hint' => 'Se perda de ADM ou sinais de instabilidade.',
                    'type' => 'tests',
                    'items' => [
                        'neer' => 'Neer',
                        'jobe' => 'Jobe',
                        'hawkins' => 'Hawkins',
                        'arco_doloroso' => 'Arco doloroso',
                        'cocar_apley' => 'Coçar de Apley',
                        'gerber' => 'Gerber',
                    ],
                ],
            ],
            'questionnaires' => ['spadi' => 'SPADI', 'dash' => 'DASH'],
        ],
        'cotovelo' => [
            'label' => 'Cotovelo',
            'source' => 'FICHA DE AVALIAÇÃO | ORTO/COTOVELO',
            'quadrant' => 'upper',
            'groups' => [
                $pain_pattern,
                [
                    'label' => 'Teste de força muscular',
                    'type' => 'tests',
                    'items' => [
                        'forca_flexao_cotovelo' => ['label' => 'Flexão de cotovelo', 'type' => 'grade'],
                        'forca_extensao_punho' => ['label' => 'Extensão de punho', 'type' => 'grade'],
                        'dinamometria' => ['label' => 'Dinamometria', 'type' => 'measure', 'unit' => 'kgf'],
                    ],
                ],
                [
                    'label' => 'Testes especiais',
                    'type' => 'tests',
                    'items' => [
                        'cozen' => 'Cozen',
                        'mill' => 'Mill',
                        'maudsley' => 'Maudsley',
                        'golfista' => 'Cotovelo de golfista',
                    ],
                ],
            ],
            'questionnaires' => [],
        ],
        'punho_mao' => [
            'label' => 'Punho e mão',
            'source' => 'FICHA DE AVALIAÇÃO | ORTO/PUNHO',
            'quadrant' => 'upper',
            'groups' => [
                $pain_pattern,
                $neural_upper,
                [
                    'label' => 'Testes especiais',
                    'type' => 'tests',
                    'items' => [
                        'finkelstein' => 'Finkelstein',
                        'phalen' => 'Phalen',
                        'phalen_reverso' => 'Phalen reverso',
                        'tinel' => 'Tinel',
                        'canal_guyon' => 'Canal de Guyon',
                    ],
                ],
            ],
            'questionnaires' => [],
        ],
        'quadril' => [
            'label' => 'Quadril',
            'source' => 'FICHA DE AVALIAÇÃO | ORTO/QUADRIL',
            'quadrant' => 'lower',
            'groups' => [
                [
                    'label' => 'Avaliação motora ativa',
                    'type' => 'movements',
                    'items' => [
                        'abducao_dl' => 'Abdução em decúbito lateral',
                        'rotacao_quadril' => 'Rotação de quadril',
                        'extensao_prono' => 'Extensão de quadril em prono',
                        'agachamento' => 'Agachamento',
                        'escada' => 'Escada',
                    ],
                ],
                [
                    'label' => 'Testes especiais',
                    'type' => 'tests',
                    'items' => [
                        'trendelenburg' => 'Trendelenburg',
                        'thomas' => 'Thomas',
                        'ely' => 'Ely',
                        'faber' => 'Patrick (FABERE)',
                        'single_leg_stance' => 'Single leg stance – 30 s',
                        'fadir' => 'FADIR (FADER-R)',
                    ],
                ],
            ],
            'questionnaires' => ['hoos' => 'HOOS', 'lequesne' => 'Questionário Algofuncional de Lequesne'],
        ],
        'joelho' => [
            'label' => 'Joelho',
            'source' => 'FICHA DE AVALIAÇÃO | ORTO/JOELHO',
            'quadrant' => 'lower',
            'groups' => [
                [
                    'label' => 'Avaliação motora ativa',
                    'type' => 'movements',
                    'items' => [
                        'agachamento_bipodal' => 'Agachamento bipodal',
                        'agachamento_unipodal' => 'Agachamento unipodal',
                        'hop_test' => [
                            'label' => 'Hop test (single / triple)',
                            'type' => 'measure',
                            'unit' => 'cm ou %',
                        ],
                        'step_down' => 'Step down test',
                    ],
                ],
                [
                    'label' => 'Testes especiais – LCA',
                    'type' => 'tests',
                    'items' => [
                        'lachman' => 'Lachman',
                        'gaveta_anterior' => 'Gaveta anterior',
                        'pivot_shift' => 'Pivot shift',
                    ],
                ],
                [
                    'label' => 'Testes especiais – LCP',
                    'type' => 'tests',
                    'items' => [
                        'gaveta_posterior' => 'Gaveta posterior',
                        'godfrey' => 'Godfrey',
                        'dial_test' => 'Dial test',
                    ],
                ],
                [
                    'label' => 'Testes especiais – Menisco',
                    'type' => 'tests',
                    'items' => [
                        'thessaly' => 'Thessaly',
                        'mcmurray' => 'McMurray',
                        'apley' => 'Apley',
                    ],
                ],
                [
                    'label' => 'Testes especiais – Ligamentos colaterais',
                    'type' => 'tests',
                    'items' => [
                        'estresse_varo_joelho' => 'LCL – Estresse em varo',
                        'estresse_valgo_joelho' => 'LCM – Estresse em valgo',
                    ],
                ],
            ],
            'questionnaires' => ['ikdc' => 'IKDC', 'akps' => 'AKPS', 'lefs' => 'LEFS'],
        ],
        'tornozelo_pe' => [
            'label' => 'Tornozelo e pé',
            'source' => 'FICHA DE AVALIAÇÃO | ORTO/TORNOZELO',
            'quadrant' => 'lower',
            'groups' => [
                [
                    'label' => 'Testes especiais',
                    'type' => 'tests',
                    'items' => [
                        'doming' => 'Doming',
                        'elevacao_halux' => 'Elevação do hálux',
                        'retirada' => 'Retirada',
                        'y_balance' => ['label' => 'Y balance test', 'type' => 'measure', 'unit' => 'cm ou %'],
                        'single_leg_calf_raise' => [
                            'label' => 'Single leg calf raise',
                            'type' => 'measure',
                            'unit' => 'repetições',
                        ],
                        'lunge' => ['label' => 'Lunge test', 'type' => 'measure', 'unit' => 'cm'],
                    ],
                ],
            ],
            'questionnaires' => [
                'visa_a' => 'VISA-A-BR (tendinopatia do aquiles)',
                'faos' => 'FAOS',
                'cait' => 'CAIT',
                'idfai' => 'IdFAI',
                'faam' => 'FAAM',
            ],
        ],
    ],

    // Avaliação motora funcional + força muscular (miótomos) e avaliação sensorial (dermátomos), como nas fichas.
    // "myotome": aparece para as áreas do mesmo "quadrant"; "dermatome": só para áreas com neuro_sensory (lombar).
    'neuro_levels' => [
        'C3' => ['quadrant' => 'upper', 'dermatome' => null, 'myotome' => 'Inclinação lateral da coluna cervical'],
        'C4' => ['quadrant' => 'upper', 'dermatome' => null, 'myotome' => 'Elevação do ombro'],
        'C5' => ['quadrant' => 'upper', 'dermatome' => null, 'myotome' => 'Abdução do ombro (deltoide)'],
        'C6' => [
            'quadrant' => 'upper',
            'dermatome' => null,
            'myotome' => 'Flexão do cotovelo (bíceps braquial) e extensão do punho',
        ],
        'C7' => [
            'quadrant' => 'upper',
            'dermatome' => null,
            'myotome' => 'Extensão do cotovelo (tríceps braquial) e flexão do punho',
        ],
        'C8' => [
            'quadrant' => 'upper',
            'dermatome' => null,
            'myotome' => 'Extensão do polegar e/ou flexão profunda dos dedos',
        ],
        'T1' => ['quadrant' => 'upper', 'dermatome' => null, 'myotome' => 'Abdução dos dedos'],
        'L1-L3' => ['quadrant' => 'lower', 'dermatome' => null, 'myotome' => 'Flexores do quadril'],
        'L2-L4' => ['quadrant' => 'lower', 'dermatome' => null, 'myotome' => 'Extensores do joelho'],
        'L1' => ['quadrant' => 'lower', 'dermatome' => 'Região inguinal', 'myotome' => null],
        'L2' => ['quadrant' => 'lower', 'dermatome' => 'Ântero-medial da coxa', 'myotome' => null],
        'L3' => ['quadrant' => 'lower', 'dermatome' => 'Medial do joelho', 'myotome' => null],
        'L4' => ['quadrant' => 'lower', 'dermatome' => 'Maléolo medial', 'myotome' => 'Dorsiflexores'],
        'L5' => [
            'quadrant' => 'lower',
            'dermatome' => 'Região dorsal e medial do pé',
            'myotome' => 'Extensor do hálux',
        ],
        'S1' => ['quadrant' => 'lower', 'dermatome' => 'Borda lateral do pé', 'myotome' => 'Flexão plantar'],
        'S1-calcaneo' => ['quadrant' => 'lower', 'dermatome' => 'Região póstero-medial do calcâneo', 'myotome' => null],
    ],

    'sensation_results' => [
        'normal' => 'Normal',
        'decreased' => 'Diminuída',
        'increased' => 'Aumentada',
        'absent' => 'Ausente',
    ],

    // Resultado de cada teste.
    'test_results' => [
        'negative' => 'Negativo',
        'positive' => 'Positivo',
        'not_done' => 'Não realizado',
    ],

    // Resultado da avaliação motora ativa.
    'movement_results' => [
        'normal' => 'Sem alteração',
        'pain' => 'Com dor',
        'limited' => 'Limitado',
        'pain_limited' => 'Com dor e limitado',
        'not_done' => 'Não realizado',
    ],
];
