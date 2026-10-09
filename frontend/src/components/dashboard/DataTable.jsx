import { PageLoading, PageError, EmptyState } from './blocks';
import { cx } from './utils';

const ALIGN = { right: 'text-right', center: 'text-center' };

/**
 * Tabel data generik.
 * columns: [{ key, header, render?(row), align?: 'left'|'right'|'center', className? }]
 * rowKey : nama field atau fungsi (row) => kunci unik.
 */
export default function DataTable({
  columns, rows, rowKey, loading = false, error = '', onRetry,
  empty = 'Tidak ada data.', footer, caption,
}) {
  if (loading) return <PageLoading />;
  if (error) return <PageError message={error} onRetry={onRetry} />;

  const getKey = typeof rowKey === 'function' ? rowKey : (row) => row[rowKey];

  return (
    <>
      {/* relative: agar elemen sr-only di dalam tabel tidak melebarkan halaman */}
      <div className="relative overflow-x-auto">
        <table className="w-full border-collapse text-[13.5px]">
          {caption && <caption className="sr-only">{caption}</caption>}
          <thead>
            <tr>
              {columns.map((c) => (
                <th
                  key={c.key}
                  scope="col"
                  className={cx(
                    'border-y border-line bg-slate-50 px-3 py-3 text-left text-[11px] font-semibold tracking-wider whitespace-nowrap text-muted uppercase max-sm:px-3',
                    ALIGN[c.align], c.className,
                  )}
                >
                  {c.header}
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {rows.length === 0 && (
              <tr><td colSpan={columns.length}><EmptyState>{empty}</EmptyState></td></tr>
            )}
            {rows.map((row) => (
              <tr key={getKey(row)} className="hover:bg-slate-50">
                {columns.map((c) => (
                  <td
                    key={c.key}
                    className={cx('border-b border-surface px-3 py-3.5 align-middle text-ink max-sm:px-3', ALIGN[c.align], c.className)}
                  >
                    {c.render ? c.render(row) : row[c.key]}
                  </td>
                ))}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      {footer && <div className="border-t border-surface px-6 py-3 text-xs text-muted">{footer}</div>}
    </>
  );
}
