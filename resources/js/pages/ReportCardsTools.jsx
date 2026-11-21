import React, { useEffect, useState } from 'react';
import Icon from '../Icon.jsx';

export default function ReportCardsTools({ total, backUrl, iconSprite }) {
    const [query, setQuery] = useState('');
    const [visible, setVisible] = useState(total);

    useEffect(() => {
        const cards = Array.from(document.querySelectorAll('[data-report-card]'));
        const needle = query.trim().toLocaleLowerCase();
        const matchingStudents = new Set();

        cards.forEach((card) => {
            const matches = (card.dataset.search || '').toLocaleLowerCase().includes(needle);
            card.hidden = !matches;
            if (matches) matchingStudents.add(card.dataset.studentKey);
        });

        setVisible(matchingStudents.size);
    }, [query]);

    return (
        <div className="emc-report-tools">
            <div className="emc-report-tools-copy">
                <span className="emc-eyebrow">Printable school reports</span>
                <h1 className="emc-page-title"><Icon name="file-text" sprite={iconSprite} />Report cards</h1>
                <p>Find a student by name or Login ID, then print the visible card or cards.</p>
            </div>
            <div className="emc-report-tools-actions">
                {total > 1 && (
                    <div className="emc-search">
                        <label className="emc-icon-label" htmlFor="report-card-search"><Icon name="search" sprite={iconSprite} />Find a student</label>
                        <input
                            id="report-card-search"
                            type="search"
                            value={query}
                            onChange={(event) => setQuery(event.target.value)}
                            placeholder="Name or Login ID"
                            autoComplete="off"
                        />
                    </div>
                )}
                <a className="emc-secondary-action" href={backUrl}><Icon name="arrow-left" sprite={iconSprite} />Back to class results</a>
                <button className="emc-primary-action emc-print-button" type="button" onClick={() => window.print()}>
                    <Icon name="printer" sprite={iconSprite} />Print {query.trim() ? 'matching' : 'visible'} cards
                </button>
                <p className="emc-result-count" role="status" aria-live="polite">
                    Showing {visible} of {total} {total === 1 ? 'card' : 'cards'}
                </p>
            </div>
        </div>
    );
}
