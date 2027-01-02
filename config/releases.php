<?php

declare(strict_types=1);

return [
    'current' => '1.4.0',

    'releases' => [
        [
            'version' => '1.4.0',
            'date' => '2027-01-01',
            'title' => 'Editor Visual Padronizado em Páginas, Eventos e Congregações',
            'summary' => 'O mesmo editor visual amigável das postagens agora está disponível em Páginas Institucionais, Eventos e no histórico das Congregações, deixando todo o painel mais simples e o portal com leitura padronizada.',
            'added' => [
                'Editor visual de textos liberado também em Páginas Institucionais, na descrição completa de Eventos e no histórico/descrição das Congregações, com botões para Negrito, Itálico, Subtítulos, Citação, Listas, Links e Desfazer/Refazer.',
                'Colagem limpa de textos trazidos do Word, Google Docs e ChatGPT e botão "Colar Markdown / Texto" disponíveis em todas essas telas, sem precisar saber HTML.',
            ],
            'changed' => [
                'Páginas Institucionais, Eventos e Congregações agora exibem subtítulos, negrito, listas e citações bíblicas com o mesmo padrão visual editorial das notícias e artigos no portal público.',
                'Manual da Central de Ajuda atualizado nos módulos de Eventos, Congregações e Páginas Institucionais explicando o uso do editor visual.',
            ],
            'fixed' => [
                'Textos antigos ou salvos sem formatação visual em Páginas, Eventos e Congregações agora são exibidos com segurança e boa leitura no portal.',
            ],
        ],
        [
            'version' => '1.3.0',
            'date' => '2026-12-31',
            'title' => 'Contador de Visitas no Painel, Missões Unificadas e Controle do Topo em Banners',
            'summary' => 'Agora é possível acompanhar os acessos do portal direto no Dashboard, gerenciar todas as publicações em destaque no topo na própria tela de Banners e navegar em uma página única de Missões.',
            'added' => [
                'Painel de "Visitas do Portal" no Dashboard com contadores de Hoje, Últimos 7 dias, Últimos 30 dias, Total acumulado e ranking das 5 páginas e publicações mais acessadas.',
                'Nova seção "Publicações em Destaque no Hero Slider" na tela de Banners, mostrando todas as matérias exibidas no topo do site com atalhos para editar ou remover do destaque em um clique.',
            ],
            'changed' => [
                'Página de Missões unificada em um único endereço oficial: todas as publicações do tipo Missões ou da categoria Missões aparecem juntas, sem repetições, tanto na página de Missões quanto na página inicial.',
                'Manual da Central de Ajuda atualizado com orientações sobre o contador de visitas, a página unificada de Missões e o controle de destaques em Banners.',
            ],
            'fixed' => [
                'Corrigida a busca rápida de conteúdos internos ao criar ou editar Banners, carregando imediatamente os atalhos e publicações recentes ao clicar no campo e exibindo aviso claro caso ocorra falha de conexão.',
            ],
        ],
        [
            'version' => '1.2.0',
            'date' => '2026-12-31',
            'title' => 'Novo Editor Visual de Textos nas Postagens',
            'summary' => 'Escrever e formatar notícias, artigos, missões e lições bíblicas ficou muito mais simples: agora o painel conta com um editor visual completo, sem precisar saber HTML.',
            'added' => [
                'Novo editor visual de textos com botões práticos para Negrito, Itálico, Subtítulos, Citação em bloco, Listas, Links e Desfazer/Refazer.',
                'Botão "Colar Markdown / Texto" que abre uma janela simples para colar textos prontos e inseri-los já formatados na matéria.',
                'Colagem limpa de textos trazidos do Word, Google Docs e ChatGPT, mantendo subtítulos, negritos, itálicos e citações sem sujeira visual.',
            ],
            'changed' => [
                'O modo de edição em HTML ficou oculto como opção avançada, deixando a tela de postagem mais limpa para toda a equipe.',
                'Manual da Central de Ajuda atualizado explicando o uso do novo editor visual no dia a dia.',
            ],
            'fixed' => [
                'Textos antigos ou enviados sem formatação visual agora são convertidos e exibidos com segurança e boa leitura no portal público.',
            ],
        ],
        [
            'version' => '1.1.0',
            'date' => '2026-12-31',
            'title' => 'Galeria Organizada, Busca de Links em Banners e Manual Completo',
            'summary' => 'Novas facilidades no painel administrativo para agilizar a criação de banners, padronizar artes de eventos, organizar galerias de fotos e orientar cada perfil da equipe.',
            'added' => [
                'Busca rápida de conteúdo interno ao criar ou editar Banners: agora é possível pesquisar e selecionar diretamente Notícias, Eventos, Artigos, Páginas, Congregações e atalhos do portal sem precisar copiar endereços manualmente.',
                'Guia de medidas recomendadas para a arte e o cartaz diretamente no cadastro e edição de Eventos.',
                'Manual completo no Guia do Administrador dentro da Central de Ajuda, com tabela comparativa de perfis e passo a passo detalhado de todos os 15 módulos do painel.',
            ],
            'changed' => [
                'Galeria de Fotos das postagens limitada a até 10 fotos por publicação, com contador em tempo real de vagas disponíveis e aviso imediato ao selecionar mais fotos que o permitido.',
            ],
            'fixed' => [
                'Correção na exibição e altura do menu lateral na versão para celular do portal público.',
            ],
        ],
        [
            'version' => '1.0.0',
            'date' => '2026-12-31',
            'title' => 'Lançamento do Novo Portal da AD Teotônio Vilela',
            'summary' => 'Primeira versão oficial do novo portal e painel editorial da AD Teotônio Vilela, reunindo notícias, congregações, agenda de eventos, TV AD, missões, artigos e envio organizado pelos correspondentes.',
            'added' => [
                'Novo portal público adaptado para celular e computador, com notícias em destaque, TV AD, agenda de eventos, missões, congregações e área de contribuição.',
                'Publicação unificada de Notícias, Artigos, Missões e Lições Bíblicas com galeria de fotos ampliável.',
                'Fluxo de envio e revisão para correspondentes das congregações, com aprovação em um clique ou devolução com orientações de ajuste.',
                'Cadastro completo de Congregações, Agenda de Eventos, Vídeos da TV AD (com atualização automática do YouTube e escolha do vídeo em destaque), Banners, Contas Bancárias/PIX e Páginas Institucionais.',
                'Ajuste automático das fotos enviadas para carregar mais rápido no celular e proteção contra textos inseguros.',
                'Central de Ajuda integrada dentro do painel, com manual prático para Correspondentes, Editores e Administradores.',
            ],
            'changed' => [
                'Painel administrativo com visual claro, organizado por seções e menus adaptados ao perfil de cada usuário.',
            ],
            'fixed' => [
                'Controle de acesso reforçado por perfil e bloqueio imediato para contas desativadas pela administração.',
            ],
        ],
    ],
];
