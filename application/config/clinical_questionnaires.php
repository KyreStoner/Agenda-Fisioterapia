<?php defined('BASEPATH') or exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| Questionários com perguntas (pontuação automática)
|--------------------------------------------------------------------------
|
| Cada questionário com perguntas aparece na ficha da região com o botão "Responder": a fisioterapeuta marca a resposta
| do paciente em cada pergunta e o sistema calcula a pontuação sozinho (e guarda as respostas no prontuário).
| Questionário sem perguntas cadastradas aparece só com o campo da pontuação.
|
| COMO CADASTRAR UM QUESTIONÁRIO DA CLÍNICA:
|  - Use como chave o mesmo id da lista de questionários da área em clinical_catalog.php (ex.: 'spadi', 'oswestry').
|    Para um questionário novo, acrescente o id também na lista da(s) área(s) no catálogo, ou use 'areas'.
|  - 'scoring': 'sum' (soma dos pontos, mostra "pontos/máximo"), 'percent' (soma ÷ máximo × 100) ou 'start_back'
|    (STarT Back: total, subescala psicossocial e risco).
|  - 'questions': lista de perguntas; cada uma com 'text' e 'options' = [['texto da resposta', pontos], ...].
|  - 'areas' (opcional): ids de áreas onde ele também aparece; ['*'] = todas.
|  - 'interpretation' (opcional): como ler o resultado, mostrado embaixo do questionário.
|  - 'source' (opcional): de onde veio o texto.
|
| Atenção a direitos autorais: vários questionários clínicos têm licença de uso. Cadastre as versões que a clínica tem
| direito de usar.
|
*/

$config['clinical_questionnaires'] = [
    // Enviado pela fisioterapeuta na ficha lombar (Anexo 1, versão brasileira do SBST). O STarT Back é da Keele
    // University; o uso clínico é gratuito, mas confira a licença antes de distribuir o sistema comercialmente.
    'start_back' => [
        'label' => 'STarT Back (SBST-Brasil)',
        'source' => 'STarT Back Screening Tool – Brasil (SBST-Brasil), versão brasileira do SBST.',
        'scoring' => 'start_back',
        'subscale' => [4, 5, 6, 7, 8], // Perguntas 5 a 9: subescala psicossocial.
        'interpretation' =>
            'Pensando nas duas últimas semanas. Baixo risco: total de 0 a 3. Médio risco: total 4 ou mais e subescala ' .
            'psicossocial (perguntas 5 a 9) até 3. Alto risco: subescala psicossocial 4 ou 5.',
        'questions' => [
            [
                'text' => 'A minha dor nas costas se espalhou pelas pernas nas duas últimas semanas.',
                'options' => [['Discordo', 0], ['Concordo', 1]],
            ],
            [
                'text' => 'Eu tive dor no ombro e/ou na nuca pelo menos uma vez nas últimas duas semanas.',
                'options' => [['Discordo', 0], ['Concordo', 1]],
            ],
            [
                'text' => 'Eu evito andar longas distâncias por causa da minha dor nas costas.',
                'options' => [['Discordo', 0], ['Concordo', 1]],
            ],
            [
                'text' => 'Nas duas últimas semanas, tenho me vestido mais devagar por causa da minha dor nas costas.',
                'options' => [['Discordo', 0], ['Concordo', 1]],
            ],
            [
                'text' => 'A atividade física não é realmente segura para uma pessoa com um problema como o meu.',
                'options' => [['Discordo', 0], ['Concordo', 1]],
            ],
            [
                'text' => 'Tenho ficado preocupado por muito tempo por causa da minha dor nas costas.',
                'options' => [['Discordo', 0], ['Concordo', 1]],
            ],
            [
                'text' => 'Eu sinto que minha dor nas costas é terrível e que nunca vai melhorar.',
                'options' => [['Discordo', 0], ['Concordo', 1]],
            ],
            [
                'text' => 'Em geral, eu não tenho gostado de todas as coisas como eu costumava gostar.',
                'options' => [['Discordo', 0], ['Concordo', 1]],
            ],
            [
                'text' => 'Em geral, quanto a sua dor nas costas o incomodou nas duas últimas semanas?',
                'options' => [['Nada', 0], ['Pouco', 0], ['Moderado', 0], ['Muito', 1], ['Extremamente', 1]],
            ],
        ],
    ],
];
