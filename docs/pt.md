---
layout: default
title: Documentação Virtual Lab
lang: pt
---

![Moodle](https://img.shields.io/badge/Moodle-4.5%2B-orange?style=flat&logo=moodle&logoColor=white)
![License](https://img.shields.io/badge/License-GPLv3-blue?style=flat)
![Status](https://img.shields.io/badge/Status-Stable-green?style=flat)
[![Latest Release](https://img.shields.io/github/v/release/jeanlucio/moodle-local_virtuallab?style=flat)](https://github.com/jeanlucio/moodle-local_virtuallab/releases)
[![Author](https://img.shields.io/badge/by-Jean_Lucio-6f42c1?style=flat)](https://marketplace.moodle.com/user/984)

[![Moodle Plugin CI](https://github.com/jeanlucio/moodle-local_virtuallab/actions/workflows/ci.yml/badge.svg)](https://github.com/jeanlucio/moodle-local_virtuallab/actions/workflows/ci.yml)
[![Last Commit](https://img.shields.io/github/last-commit/jeanlucio/moodle-local_virtuallab?style=flat)](https://github.com/jeanlucio/moodle-local_virtuallab/commits)
[![Open Issues](https://img.shields.io/github/issues/jeanlucio/moodle-local_virtuallab?style=flat)](https://github.com/jeanlucio/moodle-local_virtuallab/issues)

O **Lab Virtual** (`local_virtuallab`) é um plugin local Moodle para **criação e manutenção em lote de cursos-laboratório** (sandboxes isolados), organizados por **turmas**, com **painel self-service** para estudantes escolherem e acessarem seus ambientes sem intervenção do administrador a cada semestre.

Cada turma vive na sua própria subcategoria de cursos, e seus **professores responsáveis gerenciam apenas a turma deles** — criando, editando, resetando e excluindo seus labs, e entrando nos cursos sem se inscrever — enquanto o administrador supervisiona tudo. Todas as operações de escrita são restritas aos cursos registrados nas tabelas do plugin, então ele nunca toca em cursos de outras disciplinas ou professores.

<p class="page-hint">👈 Use a barra lateral para ir a qualquer seção desta página.</p>

<div class="video-embed">
  <iframe src="https://www.youtube-nocookie.com/embed/dVqBsCGE-jc" title="Lab Virtual — Demonstração do plugin para Moodle (Português)" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
</div>
<p class="video-caption">🎬 <a href="https://youtu.be/dVqBsCGE-jc" target="_blank" rel="noopener">Assistir no YouTube (Português)</a> · <a href="https://youtu.be/nDe3qhPU29M" target="_blank" rel="noopener">Watch in English</a></p>

---

<span id="features"></span>
{% include_relative pt/features.md %}

<span id="educational-purpose"></span>
{% include_relative pt/educational-purpose.md %}

<span id="requirements"></span>
{% include_relative pt/requirements.md %}

<span id="deployment"></span>
{% include_relative pt/deployment.md %}

<span id="installation"></span>
{% include_relative pt/installation.md %}

<span id="roles"></span>
{% include_relative pt/roles.md %}

<span id="settings"></span>
{% include_relative pt/settings.md %}

<span id="usage"></span>
{% include_relative pt/usage.md %}

<span id="lifecycle"></span>
{% include_relative pt/lifecycle.md %}

<span id="testing"></span>
{% include_relative pt/testing.md %}

<span id="security"></span>
{% include_relative pt/security.md %}

<span id="license"></span>
{% include_relative pt/license.md %}
