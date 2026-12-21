# 🔐 Segurança e Conformidade

* Duas capabilities: `local/virtuallab:manage` (assinável no sistema para admins e numa categoria de curso para professores delegados) e `local/virtuallab:view`.
* A página de gerenciamento é escopada por contexto de categoria — admins gerenciam todas as turmas, o professor delegado só as dele; criar turma é restrito aos admins.
* Cada ação de escrita verifica a capability no contexto correto e valida `require_sesskey()`.
* Todas as queries usam parâmetros nomeados — sem superfície de SQL injection.
* Verificação de propriedade cruzada em todo reset e exclusão: um lab só pode ser modificado pela turma em que foi criado. A exclusão da subcategoria é protegida para remover apenas uma subcategoria vazia e pertencente ao plugin.
* O único dado pessoal armazenado é a designação de professor responsável por turma (`local_virtuallab_batch_teachers.userid`). O Privacy Provider o declara, escopado ao contexto de categoria da turma, e oferece exportação/exclusão (um usuário, um conjunto de usuários ou o contexto inteiro).
