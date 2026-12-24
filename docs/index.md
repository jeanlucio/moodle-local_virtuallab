---
layout: default
title: Virtual Lab Documentation
lang: en
---

![Moodle](https://img.shields.io/badge/Moodle-4.5%2B-orange?style=flat&logo=moodle&logoColor=white)
![License](https://img.shields.io/badge/License-GPLv3-blue?style=flat)
![Status](https://img.shields.io/badge/Status-Stable-green?style=flat)
[![Latest Release](https://img.shields.io/github/v/release/jeanlucio/moodle-local_virtuallab?style=flat)](https://github.com/jeanlucio/moodle-local_virtuallab/releases)
[![Author](https://img.shields.io/badge/by-Jean_Lucio-6f42c1?style=flat)](https://marketplace.moodle.com/user/984)

[![Moodle Plugin CI](https://github.com/jeanlucio/moodle-local_virtuallab/actions/workflows/ci.yml/badge.svg)](https://github.com/jeanlucio/moodle-local_virtuallab/actions/workflows/ci.yml)
[![Last Commit](https://img.shields.io/github/last-commit/jeanlucio/moodle-local_virtuallab?style=flat)](https://github.com/jeanlucio/moodle-local_virtuallab/commits)
[![Open Issues](https://img.shields.io/github/issues/jeanlucio/moodle-local_virtuallab?style=flat)](https://github.com/jeanlucio/moodle-local_virtuallab/issues)

**Virtual Lab** (`local_virtuallab`) is a Moodle local plugin for **batch creation and lifecycle management of sandbox lab courses**, organised into **batches** (one per class or discipline), with a **self-service student panel** so students can pick and join their workspace without any admin intervention each semester.

Each batch lives in its own course subcategory, and its **responsible teachers manage only their own batch** — creating, editing, resetting and deleting their labs, and entering the courses without being enrolled — while the administrator oversees everything. All write operations are scoped to courses registered in the plugin's own tables, so it never touches courses that belong to other teachers or disciplines.

<p class="page-hint">👈 Use the sidebar to jump to any section on this page.</p>

<div class="video-embed">
  <iframe src="https://www.youtube-nocookie.com/embed/nDe3qhPU29M" title="Virtual Lab — Moodle Plugin Walkthrough (English)" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
</div>
<p class="video-caption">🎬 <a href="https://youtu.be/nDe3qhPU29M" target="_blank" rel="noopener">Watch on YouTube (English)</a> · <a href="https://youtu.be/dVqBsCGE-jc" target="_blank" rel="noopener">Assistir em Português</a></p>

---

<span id="features"></span>
{% include_relative en/features.md %}

<span id="educational-purpose"></span>
{% include_relative en/educational-purpose.md %}

<span id="requirements"></span>
{% include_relative en/requirements.md %}

<span id="deployment"></span>
{% include_relative en/deployment.md %}

<span id="installation"></span>
{% include_relative en/installation.md %}

<span id="roles"></span>
{% include_relative en/roles.md %}

<span id="settings"></span>
{% include_relative en/settings.md %}

<span id="usage"></span>
{% include_relative en/usage.md %}

<span id="lifecycle"></span>
{% include_relative en/lifecycle.md %}

<span id="testing"></span>
{% include_relative en/testing.md %}

<span id="security"></span>
{% include_relative en/security.md %}

<span id="license"></span>
{% include_relative en/license.md %}
