export default function Footer({ site_name }: { site_name: string }) {
    return (
        <div className="footer__orbit">
            <span>&copy; {new Date().getFullYear()} {site_name}</span>
            <code>theme: Cosmos/orbit ← Cosmos/blank</code>
        </div>
    );
}
