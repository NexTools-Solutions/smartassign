# Changelog

## [Unreleased]

### Adicionado
- Banner de serviços da NexTool no topo da configuração (catálogo ITIL, suporte GLPI e o módulo Smart Assign do NexTool).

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
