# Changelog

## [Unreleased]

## [2.4.1] - 2026-12-26

### Segurança
- Ativar e Desativar categorias em massa exigem o direito de alterar a Configuração também na execução. Antes, a checagem existia só no menu de ações.

### Alterado
- Os scripts da página do plugin seguem a política de segurança de conteúdo (CSP) das próximas versões do GLPI 11 e 12.

### Corrigido
- Descrição e etiquetas em inglês no arquivo do catálogo do GLPI.

## [2.4.0] - 2026-12-15

### Adicionado
- Vitrine da NexTool no topo da página do plugin, com as soluções da NexTool e efeito ao passar o mouse.
- Página do plugin com abas verticais: Configurações, Categorias e Sobre.
- Aba Categorias na grade nativa do GLPI (paginação, busca, colunas, exportação) com ações em massa Ativar e Desativar.
- Aba Sobre com o funcionamento do plugin, os modos de distribuição, quem é a NexTool e as informações da versão.

### Corrigido
- Tela de configuração lenta ou travando com milhares de categorias (renderizava todas de uma vez).
- Salvar com mais de cerca de 990 categorias descartava as excedentes em silêncio (limite max_input_vars do PHP).

## [2.3.0] - 2026-12-14

### Adicionado
- Compatibilidade com GLPI 11 e GLPI 12 (o mesmo pacote roda em GLPI 10.0, 11.0 e 12.0).
- Quando o módulo Smart Assign do NexTool está ativo, o plugin fica pausado e avisa na tela de configuração, para o mesmo chamado não ser atribuído duas vezes.

### Corrigido
- Atualizar o plugin não apaga mais a configuração (o install fazia TRUNCATE) nem falha com tabelas existentes.
- Os modos Balanceamento, tipo Categoria e "Atribuir grupo" voltam a funcionar (a opção salva era comparada como texto e nunca era aplicada).
- Balanceamento passa a considerar técnicos sem nenhum chamado aberto e respeita categorias inativas.
- Atribuir o chamado não remove mais o grupo requerente nem o observador, só o grupo atribuído.
- Botão "Selecionar/Desmarcar tudo" invertia os valores das categorias ao salvar.
- Mensagem de depuração "Hook Hanlder: ITEM UPDATE" deixou de aparecer a cada edição de chamado.
- Tela de configuração exige o direito de Configuração e usa o CSRF nativo do GLPI.
- Classes renomeadas: os nomes antigos colidiam com o módulo Smart Assign do NexTool (fatal error com os dois instalados).
- Log movido para o diretório de log do GLPI (`files/_log/smartassign/`), sem gravar o conteúdo dos chamados.
