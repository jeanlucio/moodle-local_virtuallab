# ⏰ Manutenção do Ciclo de Vida

O plugin inclui uma tarefa agendada noturna (`maintenance_task`) que roda às **02:00** por padrão. Ela processa **cada turma com as configurações efetivas dela** (override da turma ou, na falta, o padrão global).

Para cada lab usa uma data de referência — `lastreset` quando definido, senão `timecreated` — e:

| Ação | Efeito |
|------|--------|
| `Nenhuma` | A turma é ignorada (padrão seguro). |
| `Resetar` | Limpa dados de usuários, inclusive o que ficou dentro das atividades (posts de fórum, envios, tentativas, comentários, grupos), e inscrições; atualiza `lastreset`. A estrutura do curso é preservada. |
| `Excluir` | Remove o curso e o registro permanentemente. |

Antes de agir, a tarefa envia um **aviso** com a antecedência configurada; depois de agir, envia um **resumo**. Ambos vão para os professores responsáveis da turma e para os editores de cada curso afetado, mais uma cópia consolidada opcional ao administrador. Definir `meses`/`ação` (da turma ou global) como `0` desabilita o processamento sem cancelar o registro da tarefa.
