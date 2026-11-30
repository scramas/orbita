{extends 'email.tpl'}

{block 'content'}
    <h2>Новая анкета</h2>
    <p>
        <strong>{if $user.fullname}{$user.fullname}{else}{$user.username}{/if}</strong><br>
        Логин: {$user.username}<br>
        {if $user.email}Email: {$user.email}<br>{/if}
    </p>
    <hr>
    {foreach $rows as $row}
        <p>
            <strong>{$row.title}</strong><br>
            {$row.value}
        </p>
    {/foreach}
{/block}
