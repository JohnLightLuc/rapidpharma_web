<?php

// [clé de route, icône, libellé, droit requis, section avant]
return [
    ['dashboard', 'dashboard', 'Tableau de bord', 'home', null],
    ['requests.index', 'inbox', 'Requêtes', 'reply', null],
    ['codes.create', 'pin', 'Remise de codes', 'codes', null],
    ['reservations.index', 'inventory', 'Mises de côté', 'retrait', null],
    ['conversations.index', 'forum', 'Discussions', 'chat', 'Conseil en ligne'],
    ['articles.index', 'article', 'Conseils publiés', 'art', null],
    ['activity.index', 'monitoring', 'Activité', 'activity', 'Officine'],
    ['box.show', 'recycling', 'Box de collecte', 'box', null],
    ['team.index', 'group', 'Équipe', 'team', null],
    ['profile.edit', 'storefront', 'Profil & garde', 'agr', null],
];
