# 🧪 Testes Automatizados

O Lab Virtual inclui suítes de testes PHPUnit (unitário/integração) e Behat (aceitação). Todo push de CI executa ambas na matriz completa (Moodle 4.5 → 5.2, PostgreSQL e MariaDB).

#### Testes unitários e de integração (PHPUnit)

| Arquivo de teste | Casos | O que é coberto |
|-----------------|------:|----------------|
| `batch_manager_test.php` | 12 | Criar/obter turma, subcategoria automática, múltiplos professores, isolamento do papel delegado, editar turma, definir prefixo, listagem; notificações enviadas apenas a professores novos; usuários suspensos excluídos; re-salvar a mesma lista não envia mensagem |
| `batch_settings_test.php` | 2 | Configuração efetiva: padrão global vs override da turma |
| `category_manager_test.php` | 3 | Guard de exclusão segura: subcategoria vazia da turma é removida; categoria não-filha ou não-vazia é mantida |
| `checklist_integration_test.php` | 7 | `is_available()` com bloco presente; `provision_course()` semeia itens, é idempotente, adiciona bloco, não duplica bloco; `sync_batch()` provisiona todos os labs e lida com lista vazia sem erros |
| `course_factory_test.php` | 4 | Quantidade correta de labs; labs usam a instância manual e nenhuma self; todos os IDs retornados; quantidade excessiva rejeitada |
| `course_registry_test.php` | 10 | Verificações de propriedade, busca em lote e validação de inscrição por turma |
| `enrolment_service_test.php` | 4 | Inscrição com sucesso; rejeição pelo limite de editores; guard de um editor por turma; mensagem de erro cobre todos os motivos de bloqueio |
| `hook_callbacks_test.php` | 5 | Nó de navegação primária visível para admins e professores de turma; invisível para usuários comuns, visitantes e sessões deslogadas |
| `lifecycle_test.php` | 4 | Sumarização de prazo (compartilhado/divergente/desabilitado); rótulo do aviso agendado; renderização de rótulos de componente e ação |
| `maintenance_service_test.php` | 7 | Reset/exclusão e guards de turma errada; reset restaura nome original do curso; shortname preservado quando já existe; exclusão de turma |
| `maintenance_task_test.php` | 13 | Casos desabilitados, reset/exclusão de labs vencidos, override por turma, lógica de data de referência; epoch global e por turma protege labs após mudança de política; sem re-aviso em execuções consecutivas |
| `notification_service_test.php` | 9 | Aviso/resumo para professores e editores; cópia ao admin condicionada à config; link do curso; prazo colapsado quando compartilhado; datas por lab quando divergentes |
| `panel_status_test.php` | 8 | Flags disponível/em uso/cheio; regras de inscrição e de um editor por turma; distinção do motivo de bloqueio (cheio vs editor em outro lab); override de maxteachers por turma |
| `privacy_provider_test.php` | 8 | Metadata declara `local_virtuallab_batch_teachers`; descoberta de contexto e de usuários escopada ao contexto de categoria da turma; exportação grava o nome da turma; exclusão de contexto completo e por usuário/usuários; contextos que não são de categoria são ignorados com segurança |
| `report_repository_test.php` | 3 | Rótulo de componente a partir do pluginname do módulo; componente core e fallback; rótulo de ação conhecido e fallback |
| `task_manager_test.php` | 8 | Parsing de `set_tasks_from_text()` (LF, CRLF, linhas em branco, trim); semântica de substituição de `set_tasks()`; sortorder de `get_tasks()`; round-trip de `get_tasks_text()`; casos limite de lista vazia |
| **Total** | **107** | |

```bash
vendor/bin/phpunit --testsuite local_virtuallab_testsuite
```

#### Testes de aceitação (Behat)

Testes de navegador ponta a ponta cobrindo os fluxos de admin, professor e estudante.

| Feature | Cenários | O que é coberto |
|---------|---------:|----------------|
| `manage_batches.feature` | 3 | Admin cria turma; gestor edita turma; admin exclui turma |
| `manage_labs.feature` | 2 | Criar labs e ver a URL do painel; resetar um lab |
| `student_panel.feature` | 5 | Cabeçalho e lista de labs; inscrição como editor (com confirmação) e entrada no curso; bloqueio de um editor por turma; sair de um lab para liberar a vaga; visitante enviado ao login |
| **Total** | **10** | |

```bash
vendor/bin/behat --tags @local_virtuallab
```
