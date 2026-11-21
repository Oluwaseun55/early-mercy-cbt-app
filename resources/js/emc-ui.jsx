import React from 'react';
import { createRoot } from 'react-dom/client';

const pages = {
    home: () => import('./pages/HomePage.jsx'),
    admin: () => import('./pages/AdminDashboard.jsx'),
    teacher: () => import('./pages/TeacherDashboard.jsx'),
    'report-cards': () => import('./pages/ReportCardsTools.jsx'),
};

document.querySelectorAll('[data-react-page]').forEach((element) => {
    const loadPage = pages[element.dataset.reactPage];
    if (!loadPage) throw new Error(`Unknown React page: ${element.dataset.reactPage}`);

    const props = JSON.parse(element.dataset.props || '{}');
    loadPage().then(({ default: Page }) => {
        createRoot(element).render(React.createElement(Page, props));
    });
});
