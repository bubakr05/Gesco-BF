import React from 'react'
import ReactDOM from 'react-dom/client'
import SaisieFluide from './SaisieFluide'

const root = document.getElementById('root');
if (root) {
    ReactDOM.createRoot(root).render(
        <React.StrictMode>
            <SaisieFluide />
        </React.StrictMode>,
    )
}
