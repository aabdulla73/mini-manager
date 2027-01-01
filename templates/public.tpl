{**
 * plugins/generic/miniManager/templates/public.tpl
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * The accessibility statement. Its body is built, and every value in it escaped, in classes/Accessibility.php.
 *}
{include file="frontend/components/header.tpl" pageTitleTranslated=$miniTitle}
<div class="page page_mini_accessibility">
	<h1>{$miniTitle|escape}</h1>
	<style>.miniAxSt{ldelim}max-width:52em;line-height:1.8{rdelim}.miniAxSt h2{ldelim}font-size:1.2em;margin-top:1.4em{rdelim}.miniAxSt__extra{ldelim}background:#f4f6f9;color:#1b2436;padding:.8em 1em;border-radius:6px{rdelim}.miniAxSt__date{ldelim}color:#5b6675;font-size:.9em{rdelim}</style>
	{$miniHtml nofilter}
</div>
{include file="frontend/components/footer.tpl"}
