# ✨ Funcionalidades

* 🗂 **Criação em lote:** Cria N cursos-lab em uma etapa, cada um com shortname único, dentro da subcategoria própria da turma.
* 🔓 **Inscrição sem chaves:** O estudante entra direto pelo painel — um clique escolhe o papel (editor ou visitante) e o inscreve pela instância de inscrição manual do curso. Não há chaves de inscrição para compartilhar ou gerenciar.
* 👥 **Múltiplos professores responsáveis:** Uma turma pode ter vários responsáveis; todos gerenciam a turma e recebem as notificações.
* 🎓 **Gestão delegada:** Os responsáveis recebem um papel escopado na subcategoria da turma, com controle total dos cursos-lab *da turma deles* (editar conteúdo, notas e inscrições, entrar sem se inscrever) — sem acesso ao resto da plataforma.
* 🖥 **Painel self-service para estudantes:** Estudantes autenticados veem todos os labs da turma, o status atual e entram com um clique; entrar como editor pede confirmação, e um estudante pode sair de um lab que já entrou para liberar a vaga e trocar.
* 🚦 **Lógica de status do lab:** Classificados automaticamente como *Disponível*, *Em uso* ou *Cheio* conforme o número de editores inscritos.
* 🔒 **Regra de um editor por turma:** Quem já é editor em um lab não assume a vaga de editor em outro lab da mesma turma — mas ainda entra como visitante.
* ✏️ **Editar turma:** Renomear, adicionar/remover co-responsáveis, mudar o prefixo dos labs e sobrescrever as configurações de ciclo de vida por turma. Quem não pode buscar os usuários do site (um professor delegado) adiciona um corresponsável pelo e-mail exato.
* ⚙️ **Configurações por turma:** Cada turma pode sobrescrever os padrões globais de editores-por-lab e da política de ciclo de vida (meses, ação, dias de aviso); campo vazio herda o padrão do site.
* 📋 **Lista de tarefas compartilhada da turma (opcional):** Quando o bloco [Teacher Checklist](https://github.com/jeanlucio/moodle-block_teacher_checklist) está instalado, o formulário de edição da turma ganha um campo de lista de tarefas; as tarefas são automaticamente provisionadas no bloco Teacher Checklist de cada novo lab criado, e o bloco é adicionado ao lab automaticamente. O botão **Aplicar a labs existentes** sincroniza retroativamente a lista para labs já criados. A funcionalidade é transparente quando o bloco não está instalado.
* 🔗 **URL do painel compartilhável:** Gestores copiam e compartilham o link direto do painel de cada turma.
* ♻️ **Resetar / 🗑 excluir / ☑️ em lote:** Reset limpa dados e inscrições, restaura o nome do curso ao valor original e preserva a estrutura do curso; exclusão remove curso e registro; ações em lote resetam ou excluem vários labs de uma vez.
* 🏭 **Excluir turma:** Remove a turma inteira, seus labs e a subcategoria.
* ⏰ **Manutenção automática do ciclo de vida:** Tarefa noturna reseta ou exclui labs vencidos, aplicando as configurações próprias de cada turma, com e-mails de aviso antecipado.
* 📅 **Prazo do ciclo de vida visível:** Um aviso único "Agendado: reset/exclusão em DATA" aparece acima da lista de gerenciamento e do painel; ele se expande para datas por lab apenas quando resets individuais causam prazos diferentes.
* 🛡 **Recontagem segura ao mudar política:** Ativar ou apertar o ciclo de vida (globalmente ou por turma) reinicia a contagem a partir desse momento para todos os labs existentes, e, com os avisos ligados, nenhum lab é processado antes de passar todo o período de aviso desde o e-mail.
* 📧 **Notificações de ciclo de vida:** E-mails de aviso e resumo para os professores responsáveis e para os editores de cada curso afetado; a cópia ao administrador é opcional.
* 🙋 **Aviso de acesso:** Um visitante logado que chega a um curso-lab sem acesso vê um aviso com o nome do(s) professor(es) responsável(is) para contato.
* 🔔 **Notificação de designação:** Quando um professor é adicionado a uma turma, ele recebe uma notificação Moodle (sino) e um e-mail com o link do painel de gerenciamento. O provider `batch_assigned` pode ser configurado por usuário em **Preferências → Mensagens**.
* 🔗 **Atalho de navegação para o professor:** Professores responsáveis veem o link **Gerenciar Lab Virtual** direto na barra superior do Moodle (e no menu mobile), sem precisar de uma URL fornecida pelo admin.
* 🔐 **Proteção de propriedade e eventos de auditoria:** Toda operação de escrita valida que o lab pertence à turma esperada; eventos são emitidos ao resetar curso, excluir curso e excluir turma.
* 📊 **Relatório de uso:** Visão geral paginada por turma com detalhamento por estudante em cada lab, com exportação CSV e Excel em ambos os níveis.
