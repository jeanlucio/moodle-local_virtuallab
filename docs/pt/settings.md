# ⚙️ Configurações

Acesse **Administração do site → Plugins → Plugins locais → Lab Virtual**. São **padrões globais**; os quatro primeiros podem ser sobrescritos por turma no formulário *Editar turma*.

| Configuração | Descrição | Padrão |
|--------------|-----------|--------|
| **Máximo de editores por lab** | Inscrições como `editingteacher` permitidas antes do lab ser marcado como *Cheio*. | `3` |
| **Ciclo de vida (meses)** | Labs mais antigos que esse limite (desde o último reset ou criação) são processados pela tarefa noturna. Use `0` para desabilitar. | `0` |
| **Ação automática** | O que a tarefa noturna faz com labs vencidos: *Nenhuma*, *Resetar* ou *Excluir*. | `Nenhuma` |
| **Dias de aviso antes da ação** | Dias antes da ação em que um e-mail de aviso é enviado. Use `0` para desabilitar. | `7` |
| **Enviar cópia ao administrador** | Quando ativo, o admin também recebe uma cópia consolidada dos e-mails de aviso e resumo. | Desligado |

O botão **Gerenciar Lab Virtual** na página de configurações leva direto ao painel de gerenciamento.
