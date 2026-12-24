# Moodle Local Virtual Lab

![Moodle](https://img.shields.io/badge/Moodle-4.5%2B-orange?style=flat&logo=moodle&logoColor=white)
![License](https://img.shields.io/badge/License-GPLv3-blue?style=flat)
![Status](https://img.shields.io/badge/Status-Stable-green?style=flat)
[![Latest Release](https://img.shields.io/github/v/release/jeanlucio/moodle-local_virtuallab?style=flat)](https://github.com/jeanlucio/moodle-local_virtuallab/releases)
[![Author](https://img.shields.io/badge/by-Jean_Lucio-6f42c1?style=flat)](https://marketplace.moodle.com/user/984)

[![Moodle Plugin CI](https://github.com/jeanlucio/moodle-local_virtuallab/actions/workflows/ci.yml/badge.svg)](https://github.com/jeanlucio/moodle-local_virtuallab/actions/workflows/ci.yml)
[![Last Commit](https://img.shields.io/github/last-commit/jeanlucio/moodle-local_virtuallab?style=flat)](https://github.com/jeanlucio/moodle-local_virtuallab/commits)
[![Open Issues](https://img.shields.io/github/issues/jeanlucio/moodle-local_virtuallab?style=flat)](https://github.com/jeanlucio/moodle-local_virtuallab/issues)

[English](#english) | [Português](#português)

---

## English

**Virtual Lab** (`local_virtuallab`) is a Moodle local plugin for **batch creation and lifecycle
management of sandbox lab courses**, organised into **batches** (one per class or discipline),
with a **self-service student panel** so students can pick and join their workspace without
any admin intervention each semester.

Each batch lives in its own course subcategory, and its **responsible teachers manage only
their own batch** — creating, editing, resetting and deleting their labs, and entering the
courses without being enrolled — while the administrator oversees everything.

📚 **[Full documentation](https://jeanlucio.github.io/moodle-local_virtuallab/)** — features,
deployment recommendation, roles and delegated access, settings, lifecycle maintenance, the
full test suite (107 PHPUnit cases + a 10-scenario Behat suite), and security & privacy
details.

🎬 **[Video walkthrough (YouTube)](https://youtu.be/nDe3qhPU29M)** — quick 2.5-minute overview of the plugin ([also in Portuguese](https://youtu.be/dVqBsCGE-jc)).

### 📦 Requirements

| Component | Version |
|-----------|---------|
| Moodle    | 4.5+    |
| PHP       | 8.1+    |

### 🛠️ Installation

1. Download the `.zip` file or clone this repository.
2. Extract the folder into your Moodle `local/` directory.
3. Rename the folder to `virtuallab` (if necessary).
   Final path:
   `your-moodle/local/virtuallab/`
4. Visit **Site administration > Notifications** to complete installation.

### 🆘 Support

Found a bug or have a question? Open an issue on the
[issue tracker](https://github.com/jeanlucio/moodle-local_virtuallab/issues).

### 📄 License

This project is licensed under the **GNU General Public License v3 (GPLv3)**.

**Copyright:** 2026 Jean Lúcio

### 👤 Maintainer

Maintained by [Jean Lúcio](https://github.com/jeanlucio).

[⬆️ Back to top](#english)

---

## Português

O **Lab Virtual** (`local_virtuallab`) é um plugin local Moodle para **criação e manutenção
em lote de cursos-laboratório** (sandboxes isolados), organizados por **turmas**, com
**painel self-service** para estudantes escolherem e acessarem seus ambientes sem intervenção
do administrador a cada semestre.

Cada turma vive na sua própria subcategoria de cursos, e seus **professores responsáveis
gerenciam apenas a turma deles** — criando, editando, resetando e excluindo seus labs, e
entrando nos cursos sem se inscrever — enquanto o administrador supervisiona tudo.

📚 **[Documentação completa](https://jeanlucio.github.io/moodle-local_virtuallab/pt.html)**
— funcionalidades, recomendação de implantação, papéis e acesso delegado, configurações,
manutenção do ciclo de vida, a suíte completa de testes (107 casos PHPUnit + suíte Behat com
10 cenários), e detalhes de segurança e privacidade.

🎬 **[Vídeo demonstrativo (YouTube)](https://youtu.be/dVqBsCGE-jc)** — visão geral de 2,5 minutos do plugin ([também em inglês](https://youtu.be/nDe3qhPU29M)).

### 📦 Requisitos

| Componente | Versão |
|------------|--------|
| Moodle     | 4.5+   |
| PHP        | 8.1+   |

### 🛠️ Instalação

1. Baixe o arquivo `.zip` ou clone este repositório.
2. Extraia na pasta `local/` do seu Moodle.
3. Renomeie para `virtuallab` (se necessário).
   Caminho final:
   `seu-moodle/local/virtuallab/`
4. Acesse **Administração do site > Notificações** para concluir a instalação.

### 🆘 Suporte

Encontrou um bug ou tem alguma dúvida? Abra uma issue no
[rastreador de issues](https://github.com/jeanlucio/moodle-local_virtuallab/issues).

### 📄 Licença

Este projeto é licenciado sob a **GNU General Public License v3 (GPLv3)**.

**Copyright:** 2026 Jean Lúcio

### 👤 Mantenedor

Mantido por [Jean Lúcio](https://github.com/jeanlucio).

[⬆️ Voltar ao topo](#português)
