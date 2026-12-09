import { Head } from '@inertiajs/react';
import { useEffect } from 'react';
import { render, type Node } from './tree';

export interface PageProps {
    tree: Node | null;
    head: { title: string; canonical: string | null; meta: Record<string, string>; css: string[]; bodyClass: string };
}

export default function Page({ tree, head }: PageProps) {
    useEffect(() => {
        document.body.className = head.bodyClass;
        for (const href of head.css) {
            const loaded = [...document.querySelectorAll('link[rel=stylesheet], style[data-href]')].some(
                (element) => (element.getAttribute('href') ?? element.getAttribute('data-href')) === href,
            );
            if (!loaded) {
                document.head.append(Object.assign(document.createElement('link'), { rel: 'stylesheet', href }));
            }
        }
    }, [head]);

    return (
        <>
            <Head>
                <title>{head.title}</title>
                {head.canonical && <link head-key="canonical" rel="canonical" href={head.canonical} />}
                {Object.entries(head.meta).map(([name, content]) => (
                    <meta key={name} head-key={name} name={name} content={content} />
                ))}
            </Head>
            {tree && render(tree)}
        </>
    );
}
