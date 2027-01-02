<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\UserRole;

class AdminHelpGuide
{
    /**
     * @return list<array{
     *     key: string,
     *     label: string,
     *     badge_color: string,
     *     summary: string,
     *     practical_use: string,
     *     can_do: list<string>,
     *     cannot_do: list<string>,
     * }>
     */
    public static function roles(): array
    {
        return [
            [
                'key' => UserRole::Admin->value,
                'label' => UserRole::Admin->label(),
                'badge_color' => 'blue',
                'summary' => 'Acesso total ao portal, equipe, configurações gerais e controle de segurança.',
                'practical_use' => 'Indicado para a coordenação geral de comunicação e secretaria da sede responsáveis pela gestão completa do site.',
                'can_do' => [
                    'Criar, editar, aprovar, devolver, publicar e remover qualquer publicação (Notícias, Artigos, Missões e Lições Bíblicas).',
                    'Gerenciar Categorias, Autores, Eventos, TV AD / Vídeos, Congregações, Banners, Páginas Institucionais e Contas / PIX.',
                    'Ler, arquivar e excluir Mensagens de Contato recebidas pelo Fale Conosco.',
                    'Criar, editar e desativar contas de Usuários, alterar Configurações do Site e consultar os Logs de Auditoria.',
                ],
                'cannot_do' => [
                    'Excluir a própria conta enquanto estiver conectado (proteção para não deixar o painel sem administrador).',
                    'Alterar ou apagar registros dos Logs de Auditoria, garantindo histórico íntegro e confiável.',
                ],
            ],
            [
                'key' => UserRole::Editor->value,
                'label' => UserRole::Editor->label(),
                'badge_color' => 'emerald',
                'summary' => 'Responsável pela rotina editorial, revisão dos correspondentes, agenda e TV AD.',
                'practical_use' => 'Indicado para revisores e membros da equipe de redação que publicam conteúdos diariamente no portal.',
                'can_do' => [
                    'Operar a Fila de Revisão: ler matérias enviadas pelos correspondentes, aprovar e publicar ou devolver com orientações.',
                    'Criar, editar e publicar diretamente Notícias, Artigos, Missões e Lições Bíblicas (inclusive escolhendo destaques da página inicial).',
                    'Gerenciar Categorias, Autores / Colunistas, Agenda de Eventos e vídeos da TV AD (manual ou sincronizando o YouTube).',
                    'Consultar a lista de Congregações e ler as Mensagens de Contato.',
                ],
                'cannot_do' => [
                    'Criar ou alterar Congregações, Banners, Páginas Institucionais, Contas / PIX, Configurações do Site ou Usuários.',
                    'Arquivar ou excluir Mensagens de Contato nem visualizar os Logs de Auditoria.',
                ],
            ],
            [
                'key' => UserRole::Correspondente->value,
                'label' => UserRole::Correspondente->label(),
                'badge_color' => 'amber',
                'summary' => 'Colaborador de congregação que redige notícias e artigos e envia para revisão.',
                'practical_use' => 'Indicado para líderes ou integrantes de comunicação das congregações que registram cultos, congressos e ações locais.',
                'can_do' => [
                    'Criar rascunhos de Notícias e Artigos com imagem de capa e galeria de até 10 fotos por postagem.',
                    'Enviar suas matérias para a Fila de Revisão e acompanhar em tempo real se foram aprovadas ou devolvidas.',
                    'Corrigir e reenviar matérias devolvidas para ajustes, além de consultar a lista de Congregações e alterar sua própria senha.',
                ],
                'cannot_do' => [
                    'Publicar matérias diretamente no portal, escolher destaques da página inicial ou criar Missões e Lições Bíblicas.',
                    'Ver, editar ou excluir envios de outros correspondentes, nem editar matérias já em revisão ou já publicadas.',
                    'Acessar Fila de Revisão, Categorias, Autores, Eventos, TV AD, Banners, Páginas, Contas / PIX, Mensagens, Usuários, Configurações ou Auditoria.',
                ],
            ],
        ];
    }

    /**
     * @return list<array{module: string, admin: string, editor: string, correspondente: string}>
     */
    public static function permissionMatrix(): array
    {
        return [
            ['module' => 'Dashboard', 'admin' => 'Acesso completo', 'editor' => 'Resumo editorial', 'correspondente' => 'Resumo dos próprios envios'],
            ['module' => 'Postagens (Notícias e Artigos)', 'admin' => 'Criar, editar, publicar e excluir', 'editor' => 'Criar, editar, publicar e excluir', 'correspondente' => 'Cria próprios rascunhos e envia p/ revisão'],
            ['module' => 'Postagens (Missões e Lições Bíblicas)', 'admin' => 'Criar, editar, publicar e excluir', 'editor' => 'Criar, editar, publicar e excluir', 'correspondente' => 'Sem acesso'],
            ['module' => 'Fila de Revisão', 'admin' => 'Aprova e devolve', 'editor' => 'Aprova e devolve', 'correspondente' => 'Sem acesso'],
            ['module' => 'Categorias e Autores', 'admin' => 'Gerenciamento completo', 'editor' => 'Gerenciamento completo', 'correspondente' => 'Sem acesso'],
            ['module' => 'Eventos (Agenda)', 'admin' => 'Gerenciamento completo', 'editor' => 'Gerenciamento completo', 'correspondente' => 'Sem acesso'],
            ['module' => 'TV AD / Vídeos', 'admin' => 'Gerenciamento e sincronização', 'editor' => 'Gerenciamento e sincronização', 'correspondente' => 'Sem acesso'],
            ['module' => 'Congregações', 'admin' => 'Cadastrar, editar e remover', 'editor' => 'Somente consulta', 'correspondente' => 'Somente consulta'],
            ['module' => 'Banners', 'admin' => 'Gerenciamento completo', 'editor' => 'Sem acesso', 'correspondente' => 'Sem acesso'],
            ['module' => 'Páginas Institucionais', 'admin' => 'Gerenciamento completo', 'editor' => 'Sem acesso', 'correspondente' => 'Sem acesso'],
            ['module' => 'Contas / PIX (Doações)', 'admin' => 'Gerenciamento completo', 'editor' => 'Sem acesso', 'correspondente' => 'Sem acesso'],
            ['module' => 'Mensagens de Contato', 'admin' => 'Ler, arquivar e excluir', 'editor' => 'Somente leitura', 'correspondente' => 'Sem acesso'],
            ['module' => 'Configurações do Site', 'admin' => 'Edição completa', 'editor' => 'Sem acesso', 'correspondente' => 'Sem acesso'],
            ['module' => 'Usuários', 'admin' => 'Criar, editar e desativar', 'editor' => 'Sem acesso', 'correspondente' => 'Sem acesso'],
            ['module' => 'Logs de Auditoria', 'admin' => 'Consulta completa', 'editor' => 'Sem acesso', 'correspondente' => 'Sem acesso'],
            ['module' => 'Meu Perfil e Senha', 'admin' => 'Própria conta', 'editor' => 'Própria conta', 'correspondente' => 'Própria conta'],
        ];
    }

    /**
     * @return list<array{
     *     id: string,
     *     number: int,
     *     title: string,
     *     icon: string,
     *     keywords: string,
     *     purpose: string,
     *     access_badges: list<array{label: string, color: string}>,
     *     access_note: string,
     *     steps: list<string>,
     *     tips: list<string>,
     * }>
     */
    public static function modules(): array
    {
        return [
            [
                'id' => 'dashboard',
                'number' => 1,
                'title' => 'Dashboard',
                'icon' => 'dashboard',
                'keywords' => 'dashboard inicio painel resumo indicadores visitas acessos trafego mais acessadas atalhos pendentes devolvidas',
                'purpose' => 'É a tela inicial do painel administrativo. Reúne os principais números do portal, o resumo de visitas dos visitantes e atalhos rápidos de acordo com o seu perfil, facilitando o acompanhamento diário.',
                'access_badges' => [
                    ['label' => UserRole::Admin->label(), 'color' => 'blue'],
                    ['label' => UserRole::Editor->label(), 'color' => 'emerald'],
                    ['label' => UserRole::Correspondente->label(), 'color' => 'amber'],
                ],
                'access_note' => 'Todos os perfis autenticados acessam o Dashboard, mas cada um vê apenas os indicadores e atalhos correspondentes ao seu trabalho.',
                'steps' => [
                    'Assim que entrar no painel, confira os cartões de destaque no topo (matérias aguardando revisão, publicações no ar, eventos futuros ou seus envios recentes).',
                    'Para Administradores e Editores, acompanhe o bloco "Visitas do Portal" com os acessos de Hoje, Últimos 7 dias, Últimos 30 dias, Total acumulado e o ranking das 5 páginas e publicações mais acessadas.',
                    'Observe também se há itens na Fila de Revisão ou mensagens não lidas e clique direto no atalho para atender.',
                    'Para Correspondentes, verifique se alguma matéria aparece como Devolvida para Ajustes para corrigir e reenviar rapidamente.',
                ],
                'tips' => [
                    'O contador de visitas ignora acessos internos do painel, robôs automáticos e atualizações repetidas da mesma página em sequência, mantendo os números mais fiéis ao público real.',
                    'Use o Dashboard como ponto de partida no início do dia para não deixar matérias de correspondentes paradas na fila.',
                    'O botão "Ver Portal Público" no rodapé da barra lateral abre o site oficial em uma nova aba para conferir o resultado final.',
                ],
            ],
            [
                'id' => 'postagens',
                'number' => 2,
                'title' => 'Postagens (Notícias, Artigos, Missões e Lições Bíblicas)',
                'icon' => 'file-text',
                'keywords' => 'postagens publicacoes noticias artigos missoes licoes biblicas editor visual html markdown word google docs chatgpt galeria 10 fotos capa destaque',
                'purpose' => 'Centraliza toda a produção editorial do site: Notícias do campo, Artigos de colunistas, Relatórios de Missões e Lições Bíblicas, cada um exibido em sua seção própria no portal.',
                'access_badges' => [
                    ['label' => UserRole::Admin->label(), 'color' => 'blue'],
                    ['label' => UserRole::Editor->label(), 'color' => 'emerald'],
                    ['label' => UserRole::Correspondente->label(), 'color' => 'amber'],
                ],
                'access_note' => 'Administradores e Editores gerenciam todos os tipos e publicam diretamente. Correspondentes criam apenas Notícias e Artigos próprios e enviam para aprovação.',
                'steps' => [
                    'Acesse Publicações (ou Meus Envios) e clique em + Nova Publicação.',
                    'Selecione o Tipo Editorial, a Categoria, a Congregação relacionada e, no caso de Artigos, o Colunista / Autor.',
                    'Preencha Título, Resumo / Linha Fina e escreva diretamente no editor visual — não é preciso saber HTML: use os botões de Negrito, Itálico, Subtítulo (H2/H3), Citação, Listas, Link e Desfazer/Refazer.',
                    'Se o texto já estiver pronto no Word, Google Docs ou ChatGPT, basta colar direto no editor (ou clicar em "Colar Markdown / Texto") para manter a formatação limpa automaticamente.',
                    'Envie uma Imagem de Capa (com pré-visualização imediata) e, se desejar, adicione até 10 fotos na Galeria de Fotos.',
                    'Defina o status (para Editores e Administradores) ou salve como Rascunho / marque o envio para a Fila de Revisão (para Correspondentes).',
                ],
                'tips' => [
                    'Você não precisa saber HTML para formatar uma matéria: o editor visual cuida de tudo e o modo HTML avançado fica oculto por padrão, disponível apenas para quem realmente desejar editar código.',
                    'Cada postagem aceita no máximo 10 fotos na galeria (até 5 MB por foto). Na edição, o contador mostra exatamente quantas vagas ainda restam; basta marcar fotos antigas para remover se quiser incluir novas.',
                    'Dê preferência a fotos horizontais para a capa e sempre preencha o Resumo, pois ele aparece nos cartões do site e ao compartilhar o link no WhatsApp.',
                    'Publicações marcadas com o tipo Missões ou vinculadas à categoria Missões são reunidas automaticamente na página oficial de Missões do portal, sem duplicidades.',
                    'Use as opções de destaque no topo e em Últimas Notícias com moderação para manter a página inicial equilibrada.',
                ],
            ],
            [
                'id' => 'fila-revisao',
                'number' => 3,
                'title' => 'Fila de Revisão',
                'icon' => 'inbox',
                'keywords' => 'fila revisao fluxo rascunho aprovacao rejeicao devolvido publicacao correspondente',
                'purpose' => 'Organiza o controle de qualidade das matérias enviadas pelos correspondentes das congregações antes de irem ao ar no portal oficial.',
                'access_badges' => [
                    ['label' => UserRole::Admin->label(), 'color' => 'blue'],
                    ['label' => UserRole::Editor->label(), 'color' => 'emerald'],
                ],
                'access_note' => 'Exclusivo para Administradores e Editores. O contador amarelo no menu lateral avisa quantas matérias aguardam análise.',
                'steps' => [
                    'O fluxo segue quatro etapas simples: Rascunho → Aguardando Revisão → Aprovado e Publicado (ou Devolvido para Ajustes).',
                    'Abra Fila de Revisão no menu lateral e clique em Analisar na matéria enviada.',
                    'Revise título, ortografia, categoria, imagem de capa e todas as fotos da galeria. Se precisar fazer ajustes rápidos, clique em Editar antes de aprovar.',
                    'Para publicar imediatamente no portal, clique em Aprovar e Publicar.',
                    'Se precisar que o correspondente corrija ou complete informações, escreva uma orientação clara no campo de motivo e clique em Devolver ao Correspondente.',
                ],
                'tips' => [
                    'Ao devolver uma matéria, seja objetivo e gentil na orientação (por exemplo: "Incluir o nome do preletor e a data do culto").',
                    'Quando o correspondente reenviar após corrigir, a matéria volta automaticamente para o topo da Fila de Revisão.',
                ],
            ],
            [
                'id' => 'categorias-autores',
                'number' => 4,
                'title' => 'Categorias e Autores',
                'icon' => 'folder',
                'keywords' => 'categorias autores colunistas pastores menu noticias organizacao foto perfil',
                'purpose' => 'Mantém a organização editorial do portal: Categorias agrupam as notícias no menu superior e filtros; Autores / Colunistas identificam pastores e professores que assinam artigos.',
                'access_badges' => [
                    ['label' => UserRole::Admin->label(), 'color' => 'blue'],
                    ['label' => UserRole::Editor->label(), 'color' => 'emerald'],
                ],
                'access_note' => 'Administradores e Editores podem criar, editar e ordenar Categorias e Autores.',
                'steps' => [
                    'Em Categorias, clique em + Nova Categoria, informe o nome, uma descrição breve e a ordem de exibição no menu Notícias.',
                    'Em Autores / Colunistas, clique em + Novo Autor, preencha nome, cargo ou título ministerial, minibiografia e envie uma foto de rosto.',
                    'Depois de cadastrados, tanto as categorias quanto os autores aparecem automaticamente para seleção ao criar ou editar uma postagem.',
                ],
                'tips' => [
                    'Evite criar muitas categorias parecidas — de 5 a 8 categorias bem definidas deixam o menu do portal muito mais limpo no computador e no celular.',
                    'Use fotos quadradas e bem iluminadas nos perfis dos colunistas para manter a faixa de Artigos elegante na página inicial.',
                ],
            ],
            [
                'id' => 'eventos',
                'number' => 5,
                'title' => 'Eventos (Agenda)',
                'icon' => 'calendar',
                'keywords' => 'eventos agenda congresso culto cartaz arte medidas 1080 1350 1200 675 editor visual formatacao negrito subtitulo citacao markdown',
                'purpose' => 'Divulga a programação da igreja (congressos, cultos especiais, seminários, batismos e festividades), destacando automaticamente os próximos eventos na página inicial.',
                'access_badges' => [
                    ['label' => UserRole::Admin->label(), 'color' => 'blue'],
                    ['label' => UserRole::Editor->label(), 'color' => 'emerald'],
                ],
                'access_note' => 'Administradores e Editores podem cadastrar, editar e publicar eventos.',
                'steps' => [
                    'Abra Eventos (Agenda) e clique em + Novo Evento.',
                    'Informe Título, resumo curto e escreva a descrição completa usando o editor visual amigável — sem precisar saber HTML: destaque horários com Negrito, organize blocos com Subtítulos, Listas e Citações, ou cole textos prontos do Word, Google Docs e ChatGPT.',
                    'Se houver, informe um link externo de inscrição ou transmissão, defina data e horário de início (e término, se aplicável) e escolha a congregação anfitriã ou um local alternativo.',
                    'Envie o Cartaz / Arte do evento seguindo o guia de medidas exibido abaixo do campo, marque como Publicado e salve.',
                ],
                'tips' => [
                    'Você não precisa saber HTML para deixar a página do evento bem organizada: o editor visual formata tudo automaticamente e aceita colar textos prontos ou usar o botão "Colar Markdown / Texto".',
                    'Medidas recomendadas para a arte/cartaz: 1080 × 1350 px (vertical 4:5, padrão Instagram) ou 1080 × 1080 px (quadrado). Para formato horizontal, use 1200 × 675 px (16:9).',
                    'Mantenha título, data e local bem centralizados na arte para não cortar no celular e prefira arquivos em PNG (artes com texto) ou JPG (fotos) abaixo de 2 MB.',
                    'Os 4 próximos eventos futuros aparecem automaticamente na página inicial; eventos passados permanecem organizados na página completa de Eventos.',
                ],
            ],
            [
                'id' => 'tv-ad-videos',
                'number' => 6,
                'title' => 'TV AD / Vídeos',
                'icon' => 'video',
                'keywords' => 'tv ad videos youtube sincronizacao automatica manual destaque transmissao culto',
                'purpose' => 'Alimenta a seção TV AD Teotônio Vilela na página inicial e a galeria de vídeos do portal com cultos, pregações e transmissões oficiais do YouTube.',
                'access_badges' => [
                    ['label' => UserRole::Admin->label(), 'color' => 'blue'],
                    ['label' => UserRole::Editor->label(), 'color' => 'emerald'],
                ],
                'access_note' => 'Administradores e Editores podem cadastrar vídeos manualmente, sincronizar com o YouTube e escolher o vídeo em destaque.',
                'steps' => [
                    'Sincronização automática: quando o código do canal oficial está preenchido em Configurações do Site, o portal busca os novos vídeos do YouTube automaticamente de hora em hora. Você também pode clicar em Sincronizar YouTube agora para puxar imediatamente.',
                    'Cadastro manual: clique em + Novo Vídeo, cole o link completo do YouTube, ajuste título e descrição se desejar e salve.',
                    'Destaque na página inicial: na listagem de vídeos, clique em Destacar no vídeo desejado para colocá-lo em evidência no bloco principal da TV AD.',
                ],
                'tips' => [
                    'Apenas um vídeo fica em destaque por vez — ao destacar um novo vídeo, o sistema substitui o anterior automaticamente.',
                    'Se algum vídeo antigo do canal não precisar aparecer no portal, basta editar e desmarcar a opção Publicado sem apagar do YouTube.',
                ],
            ],
            [
                'id' => 'banners',
                'number' => 7,
                'title' => 'Banners',
                'icon' => 'image',
                'keywords' => 'banners topo lateral campanha medidas 1920 720 800 600 link interno busca destino hero destaque remover',
                'purpose' => 'Controla tudo o que aparece em maior destaque na página inicial: os banners do Topo, o quadro Lateral / Campanha e a lista das publicações marcadas para o carrossel principal do topo.',
                'access_badges' => [
                    ['label' => UserRole::Admin->label(), 'color' => 'blue'],
                ],
                'access_note' => 'Módulo exclusivo do Administrador.',
                'steps' => [
                    'Acesse Banners e clique em + Novo Banner para cadastrar uma arte manual.',
                    'Escolha a Posição (Topo ou Lateral / Campanha), preencha Título e Subtítulo (usado no topo).',
                    'Para definir para onde o banner leva ao clicar, clique no campo "Ou escolher conteúdo do site" para ver os atalhos e conteúdos recentes ou digite parte do título para pesquisar Notícias, Eventos, Artigos, Páginas e Congregações — ou cole qualquer link externo diretamente em Link de Destino.',
                    'Envie a imagem respeitando as medidas recomendadas, defina opcionalmente datas de início e fim de veiculação, ordem e marque como Ativo.',
                    'Logo abaixo da lista de banners, confira o bloco "Publicações em Destaque no Hero Slider": ali aparecem todas as notícias e matérias destacadas no topo do site, com botões rápidos para Editar publicação ou Remover do Hero sem tirar a matéria do ar.',
                ],
                'tips' => [
                    'Banner de Topo: use 1920 × 720 px (compatível com 1920 × 600 px ou 1920 × 800 px), mantendo rostos e textos nos 70% centrais e evitando informações nos 20% inferiores.',
                    'Banner Lateral / Campanha: use 800 × 600 px ou 1080 × 1080 px (quadrado), evitando textos colados na borda inferior.',
                    'Use o botão "Remover do Hero" sempre que quiser renovar rapidamente o carrossel do topo sem precisar editar cada notícia separadamente.',
                    'Programe a data de término em campanhas temporárias para o banner sair do ar automaticamente assim que o evento acabar.',
                ],
            ],
            [
                'id' => 'congregacoes',
                'number' => 8,
                'title' => 'Congregações',
                'icon' => 'map-pin',
                'keywords' => 'congregacoes templo sede bairro endereco dirigente pastor horarios cultos mapa historico descricao editor visual',
                'purpose' => 'Mantém o cadastro oficial do Templo Sede e de todas as congregações do campo, criando automaticamente uma página individual para cada congregação no portal.',
                'access_badges' => [
                    ['label' => UserRole::Admin->label(), 'color' => 'blue'],
                    ['label' => UserRole::Editor->label().' (consulta)', 'color' => 'gray'],
                    ['label' => UserRole::Correspondente->label().' (consulta)', 'color' => 'gray'],
                ],
                'access_note' => 'Somente Administradores podem criar, editar ou remover congregações. Editores e Correspondentes podem consultar a listagem.',
                'steps' => [
                    'Acesse Congregações e clique em + Nova Congregação (ou Editar em uma existente).',
                    'Preencha nome da congregação, bairro, endereço completo, pastor ou dirigente, telefone, horários de cultos (um por linha) e link do Google Maps.',
                    'No campo Histórico / Descrição da Congregação, utilize o editor visual amigável para apresentar a igreja, departamentos e atividades com subtítulos, listas e destaques sem precisar saber HTML.',
                    'Envie uma foto atualizada da fachada, informe se é o Templo Sede, defina a ordem de exibição e mantenha como Ativa.',
                ],
                'tips' => [
                    'Todas as notícias e eventos vinculados a uma congregação aparecem automaticamente reunidos dentro da página própria dela no portal.',
                    'Sempre mantenha os horários de cultos atualizados para visitantes que procuram uma congregação próxima ao seu bairro.',
                ],
            ],
            [
                'id' => 'paginas-institucionais',
                'number' => 9,
                'title' => 'Páginas Institucionais',
                'icon' => 'file',
                'keywords' => 'paginas institucionais historico cremos diretoria pastores departamentos lgpd menu rodape editor visual formatacao markdown html',
                'purpose' => 'Permite gerenciar páginas fixas da igreja — como Histórico, Cremos, Diretoria, Galeria de Pastores, Departamentos e Política de Privacidade (LGPD).',
                'access_badges' => [
                    ['label' => UserRole::Admin->label(), 'color' => 'blue'],
                ],
                'access_note' => 'Módulo exclusivo do Administrador.',
                'steps' => [
                    'Acesse Páginas Institucionais e clique em Editar na página desejada ou em + Nova Página.',
                    'Atualize título, subtítulo, imagem de cabeçalho (opcional) e escreva o texto completo no editor visual — sem precisar saber HTML: use os botões de Negrito, Itálico, Subtítulos, Citação, Listas, Link e Desfazer/Refazer.',
                    'Se o texto institucional já estiver pronto no Word, Google Docs ou ChatGPT, basta colar direto no editor ou usar o botão "Colar Markdown / Texto" para preservar a formatação limpa.',
                    'Escolha onde a página aparecerá: no menu superior (AD Teotônio Vilela), no rodapé do site ou como página avulsa acessível por link direto.',
                    'Defina a ordem de exibição, mantenha marcada como Publicada e salve.',
                ],
                'tips' => [
                    'Você não precisa saber HTML para editar páginas institucionais: o editor visual cuida da formatação e o modo HTML avançado fica recolhido por padrão, disponível apenas para ajustes pontuais.',
                    'Organize textos longos com subtítulos, listas e citações para facilitar a leitura no celular.',
                    'Sempre que trocar a diretoria ou atualizar departamentos, revise as páginas institucionais correspondentes para manter o portal fiel à realidade da igreja.',
                ],
            ],
            [
                'id' => 'contas-pix',
                'number' => 10,
                'title' => 'Contas / PIX (Doações)',
                'icon' => 'landmark',
                'keywords' => 'contas pix doacoes dizimos ofertas missoes banco agencia chave copiar',
                'purpose' => 'Exibe os dados bancários e chaves PIX oficiais da igreja na faixa de contribuição da página inicial, com botão prático de "Copiar PIX" para os membros.',
                'access_badges' => [
                    ['label' => UserRole::Admin->label(), 'color' => 'blue'],
                ],
                'access_note' => 'Módulo exclusivo do Administrador.',
                'steps' => [
                    'Acesse Contas / PIX e clique em + Nova Conta.',
                    'Informe a finalidade (ex.: Dízimos e Ofertas, Missões, Construção), o nome do banco ou tipo de chave PIX, a chave/dados da conta e o favorecido.',
                    'Defina a ordem de exibição, marque como Ativa e salve.',
                ],
                'tips' => [
                    'Confira cada dígito da chave PIX e do CNPJ antes de salvar e faça um teste clicando em "Copiar PIX" na página inicial.',
                    'Se nenhuma conta estiver ativa, a faixa azul de contribuição se oculta automaticamente no portal, sem deixar espaços vazios.',
                ],
            ],
            [
                'id' => 'mensagens-contato',
                'number' => 11,
                'title' => 'Mensagens de Contato',
                'icon' => 'mail',
                'keywords' => 'mensagens contato fale conosco visitantes pedidos oracao arquivar leitura',
                'purpose' => 'Reúne todas as mensagens, dúvidas e pedidos enviados pelos visitantes através do formulário Fale Conosco do portal público.',
                'access_badges' => [
                    ['label' => UserRole::Admin->label(), 'color' => 'blue'],
                    ['label' => UserRole::Editor->label().' (leitura)', 'color' => 'gray'],
                ],
                'access_note' => 'Administradores podem ler, arquivar e excluir mensagens. Editores podem apenas visualizar. O contador no menu lateral indica mensagens ainda não lidas.',
                'steps' => [
                    'Clique em Mensagens no menu lateral para ver as mensagens recebidas, com destaque visual para as ainda não lidas.',
                    'Clique na mensagem para abrir o conteúdo completo, e-mail e telefone informados pelo visitante.',
                    'Após responder ao visitante por e-mail ou telefone/WhatsApp, clique em Arquivar (Administradores) para manter a caixa organizada.',
                ],
                'tips' => [
                    'Verifique a caixa de mensagens regularmente para dar retorno rápido a pedidos de informação ou contato pastoral.',
                    'Prefira arquivar mensagens já atendidas em vez de excluir, mantendo um histórico organizado.',
                ],
            ],
            [
                'id' => 'configuracoes-site',
                'number' => 12,
                'title' => 'Configurações do Site',
                'icon' => 'settings',
                'keywords' => 'configuracoes site sede endereco horarios telefone email redes sociais youtube secoes',
                'purpose' => 'Concentra as informações institucionais exibidas no cabeçalho, no rodapé e na página de contato, além da integração com o YouTube e a visibilidade das seções da página inicial.',
                'access_badges' => [
                    ['label' => UserRole::Admin->label(), 'color' => 'blue'],
                ],
                'access_note' => 'Módulo exclusivo do Administrador.',
                'steps' => [
                    'Acesse Configurações no menu lateral.',
                    'Atualize nome do portal, slogan, endereço e horários de cultos do Templo Sede, telefone e e-mail de contato.',
                    'Informe os links oficiais de Facebook, Instagram, YouTube e WhatsApp — somente as redes preenchidas aparecem nos ícones do portal.',
                    'Para a TV AD automática, informe o código do canal oficial do YouTube (e, opcionalmente, a chave de integração do YouTube se configurada) e clique em Salvar Configurações.',
                ],
                'tips' => [
                    'Ao preencher os horários de cultos do Templo Sede, escreva um dia por linha para ficar bem alinhado no rodapé do portal.',
                    'Sempre cole os links completos das redes sociais começando com https://.',
                ],
            ],
            [
                'id' => 'usuarios',
                'number' => 13,
                'title' => 'Usuários',
                'icon' => 'users',
                'keywords' => 'usuarios contas perfis administrador editor correspondente desativar senha congregacao',
                'purpose' => 'Gerencia todas as pessoas autorizadas a acessar o painel administrativo, definindo o perfil de permissão e a congregação vinculada de cada colaborador.',
                'access_badges' => [
                    ['label' => UserRole::Admin->label(), 'color' => 'blue'],
                ],
                'access_note' => 'Módulo exclusivo do Administrador.',
                'steps' => [
                    'Acesse Usuários e clique em + Novo Usuário.',
                    'Preencha nome, e-mail de acesso, senha inicial e escolha o Perfil (Administrador, Editor ou Correspondente).',
                    'Para Correspondentes, selecione a Congregação padrão para que já venha preenchida quando ele criar novas matérias.',
                    'Para encerrar o acesso de um colaborador que saiu da equipe, edite a conta e desmarque "Conta ativa" — o bloqueio é imediato.',
                ],
                'tips' => [
                    'Prefira desativar uma conta em vez de apagar o usuário: assim todo o histórico de matérias e revisões daquela pessoa continua intacto.',
                    'Peça sempre que cada novo colaborador troque sua senha inicial em Meu Perfil logo no primeiro acesso.',
                ],
            ],
            [
                'id' => 'logs-auditoria',
                'number' => 14,
                'title' => 'Logs de Auditoria',
                'icon' => 'shield',
                'keywords' => 'logs auditoria historico registro seguranca quem alterou aprovou devolveu',
                'purpose' => 'Mantém um registro cronológico de todas as ações importantes feitas no painel — como criação, edição, aprovação, devolução e exclusão de conteúdos, usuários e configurações.',
                'access_badges' => [
                    ['label' => UserRole::Admin->label(), 'color' => 'blue'],
                ],
                'access_note' => 'Consulta exclusiva do Administrador. Os registros são somente leitura e não podem ser alterados nem apagados.',
                'steps' => [
                    'Acesse Auditoria no menu lateral.',
                    'Utilize os filtros disponíveis (por usuário, ação ou busca) para localizar rapidamente um evento específico.',
                    'Confira a data, a hora, o responsável e a descrição detalhada da ação realizada.',
                ],
                'tips' => [
                    'Use a Auditoria sempre que precisar confirmar quando uma matéria foi aprovada, devolvida ou quando uma configuração do portal foi alterada.',
                ],
            ],
            [
                'id' => 'meu-perfil',
                'number' => 15,
                'title' => 'Meu Perfil e Alteração de Senha',
                'icon' => 'user',
                'keywords' => 'meu perfil senha alterar seguranca primeiro acesso conta pessoal',
                'purpose' => 'Permite consultar os dados da sua conta (nome, e-mail, perfil e congregação vinculada) e trocar a sua senha pessoal com segurança.',
                'access_badges' => [
                    ['label' => UserRole::Admin->label(), 'color' => 'blue'],
                    ['label' => UserRole::Editor->label(), 'color' => 'emerald'],
                    ['label' => UserRole::Correspondente->label(), 'color' => 'amber'],
                ],
                'access_note' => 'Disponível para todos os usuários autenticados (cada pessoa altera apenas a própria senha).',
                'steps' => [
                    'Clique no seu nome no rodapé da barra lateral (ou no topo do painel) para abrir Meu Perfil.',
                    'No formulário de alteração de senha, digite sua senha atual.',
                    'Informe a nova senha (mínimo de 8 caracteres), repita para confirmar e clique em Salvar Nova Senha.',
                ],
                'tips' => [
                    'Use uma senha forte combinando letras maiúsculas, minúsculas e números, e nunca compartilhe seu acesso com outra pessoa.',
                    'Ao sair de um computador compartilhado (como o da secretaria), clique sempre em Sair no topo do painel.',
                ],
            ],
        ];
    }
}
