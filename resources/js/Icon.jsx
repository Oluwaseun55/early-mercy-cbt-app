import React from 'react';

export default function Icon({ name, sprite }) {
    if (!name || !sprite) return null;
    return (
        <svg className="emc-icon" aria-hidden="true" focusable="false">
            <use href={`${sprite}#icon-${name}`} />
        </svg>
    );
}
