{**
 * plugins/generic/miniManager/templates/page.tpl
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * A page of the plugin in the dashboard. Its body is built, and every value in it escaped, in classes/; v-pre keeps Vue from reading it as a template.
 *}
{extends file="layouts/backend.tpl"}

{block name="page"}
	<div class="miniEd" v-pre>{$miniHtml nofilter}</div>
{/block}
