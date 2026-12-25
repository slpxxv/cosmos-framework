import { createElement, Fragment, type ReactNode } from 'react';
import { component } from './registry';

export type Node =
    | {
          type: 'container';
          name: string;
          alias: string;
          tag?: string;
          id?: string;
          className?: string;
          children: Node[];
      }
    | {
          type: 'component';
          name: string;
          alias: string;
          component: string;
          props: Record<string, unknown>;
          children: Node[];
          hint?: string;
      }
    | { type: 'html'; name: string; alias: string; html: string };

export function componentKeys(node: Node | null, keys: string[] = []): string[] {
    if (!node || node.type === 'html') return keys;
    if (node.type === 'component') keys.push(node.component);
    for (const child of node.children) componentKeys(child, keys);

    return keys;
}

export function render(node: Node): ReactNode {
    if (node.type === 'html') {
        // biome-ignore lint/security/noDangerouslySetInnerHtml: HTML rendered by the Blade templates of the server
        return <div key={node.name} style={{ display: 'contents' }} dangerouslySetInnerHTML={{ __html: node.html }} />;
    }

    const children = node.children.map(render);

    if (node.type === 'container') {
        return node.tag ? (
            createElement(node.tag, { key: node.name, id: node.id, className: node.className }, children)
        ) : (
            <Fragment key={node.name}>{children}</Fragment>
        );
    }

    const slot = (alias: string): ReactNode => {
        const child = node.children.find((candidate) => candidate.alias === alias);

        return child ? render(child) : null;
    };
    const element = createElement(
        component(node.component),
        { ...node.props, slot },
        children.length ? children : undefined,
    );

    return node.hint ? (
        <div key={node.name} style={{ outline: '1px dashed #d33' }} title={node.hint}>
            {element}
        </div>
    ) : (
        <Fragment key={node.name}>{element}</Fragment>
    );
}
