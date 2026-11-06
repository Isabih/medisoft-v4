import {
  AlertTriangle,
  CalendarDays,
  PackageCheck,
  PackagePlus,
  Pill,
  X
} from 'lucide-react';
import { buildDrugStoreLedger, formatDate, quantity } from '../pages/arvPharmacyShared.js';

function StatusPill({ value }) {
  const tone = value === 'Reorder' ? 'danger' : value === 'Available' ? 'success' : 'muted';
  return <span className={`vl-pill ${tone}`}>{value || '-'}</span>;
}

export default function ArvStoreCard({
  open,
  onClose,
  drug,
  stockRow,
  receipts = [],
  history = [],
  period = {},
  onReceiveStock,
  onDispense
}) {
  if (!open || !drug || !stockRow) return null;

  const ledger = buildDrugStoreLedger({
    drug,
    stockRow,
    receipts,
    history,
    period
  });

  const periodStockIn = ledger.dailyLedger.reduce((sum, row) => sum + row.stockIn, 0);
  const periodStockOut = ledger.dailyLedger.reduce((sum, row) => sum + row.stockOut, 0);
  const activeDays = ledger.dailyLedger.filter((row) => row.stockIn > 0 || row.stockOut > 0).length;

  return (
    <div className="store-card-overlay" role="dialog" aria-modal="true" aria-labelledby="store-card-title">
      <button type="button" className="store-card-backdrop" aria-label="Close store card" onClick={onClose} />
      <section className="store-card panel">
        <div className="store-card-header">
          <div>
            <span className="eyebrow">ARV Store Card</span>
            <h2 id="store-card-title">{drug}</h2>
            <p>{stockRow.unit || 'units'} · {formatDate(period.start)} to {formatDate(period.end)}</p>
          </div>
          <div className="store-card-header-actions">
            <StatusPill value={stockRow.status || 'Available'} />
            <button type="button" className="secondary-btn icon-btn" onClick={onClose} aria-label="Close">
              <X size={18} />
            </button>
          </div>
        </div>

        <div className="store-card-kpis">
          <article>
            <PackageCheck size={18} />
            <strong>{quantity(stockRow.closingStock)}</strong>
            <span>Current balance</span>
          </article>
          <article>
            <PackagePlus size={18} />
            <strong>{quantity(periodStockIn)}</strong>
            <span>Stock in (period)</span>
          </article>
          <article>
            <Pill size={18} />
            <strong>{quantity(periodStockOut)}</strong>
            <span>Stock out (period)</span>
          </article>
          <article>
            <CalendarDays size={18} />
            <strong>{activeDays}</strong>
            <span>Active days</span>
          </article>
        </div>

        {stockRow.status === 'Reorder' && (
          <div className="smart-alert alert-danger store-card-alert">
            <div className="alert-icon"><AlertTriangle size={16} /></div>
            <div className="alert-content">
              <p>Balance is at or below minimum stock ({quantity(stockRow.minimumStock)}). Review procurement and receive stock.</p>
            </div>
          </div>
        )}

        <div className="store-card-grid">
          <section className="store-card-section">
            <div className="section-title compact">
              <div>
                <h3>Drug / Regimen Profile</h3>
                <span>Stock configuration and batch summary</span>
              </div>
            </div>
            <dl className="profile-details store-card-details">
              <div><dt>Minimum stock</dt><dd>{quantity(stockRow.minimumStock)} {stockRow.unit}</dd></div>
              <div><dt>Received (period)</dt><dd>{quantity(stockRow.receivedInPeriod)}</dd></div>
              <div><dt>Received (all time)</dt><dd>{quantity(stockRow.receivedAllTime)}</dd></div>
              <div><dt>Dispensed (period)</dt><dd>{quantity(stockRow.dispensedInPeriod)}</dd></div>
              <div><dt>Dispensed (all time)</dt><dd>{quantity(stockRow.dispensedAllTime)}</dd></div>
              <div><dt>Earliest expiry</dt><dd>{formatDate(stockRow.earliestExpiry)}</dd></div>
              <div><dt>Batches on hand</dt><dd>{quantity(stockRow.batchCount || ledger.batches.length)}</dd></div>
              <div><dt>Opening balance (period)</dt><dd>{quantity(ledger.openingBalance)}</dd></div>
            </dl>
          </section>

          <section className="store-card-section">
            <div className="section-title compact">
              <div>
                <h3>Received Batches</h3>
                <span>{ledger.batches.length} batch records</span>
              </div>
            </div>
            <div className="table-scroll store-card-batch-table">
              <table>
                <thead>
                  <tr>
                    <th>Date</th>
                    <th>Batch</th>
                    <th>Qty</th>
                    <th>Expiry</th>
                    <th>Source</th>
                  </tr>
                </thead>
                <tbody>
                  {ledger.batches.map((batch) => (
                    <tr key={batch.id || `${batch.batchNumber}-${batch.receivedDate}`}>
                      <td>{formatDate(batch.receivedDate)}</td>
                      <td>{batch.batchNumber || '-'}</td>
                      <td>{quantity(batch.quantity)} {batch.unit || stockRow.unit}</td>
                      <td>{formatDate(batch.expiryDate)}</td>
                      <td>{batch.source || '-'}</td>
                    </tr>
                  ))}
                  {ledger.batches.length === 0 && (
                    <tr><td colSpan="5" className="empty-state">No batch receipts recorded for this drug.</td></tr>
                  )}
                </tbody>
              </table>
            </div>
          </section>
        </div>

        <section className="store-card-section">
          <div className="section-title compact">
            <div>
              <h3>Stock Movement Ledger</h3>
              <span>Stock in, stock out, and running balance by date</span>
            </div>
          </div>
          <div className="table-scroll">
            <table className="vl-table pharmacy-table store-card-ledger-table">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Stock In</th>
                  <th>Stock Out</th>
                  <th>Balance</th>
                  <th>Movements</th>
                </tr>
              </thead>
              <tbody>
                {ledger.dailyLedger.map((row) => (
                  <tr key={row.date} className={row.stockIn || row.stockOut ? 'ledger-active' : ''}>
                    <td>{formatDate(row.date)}</td>
                    <td className="ledger-in">{row.stockIn ? quantity(row.stockIn) : '-'}</td>
                    <td className="ledger-out">{row.stockOut ? quantity(row.stockOut) : '-'}</td>
                    <td><strong>{quantity(row.balance)}</strong></td>
                    <td>
                      {row.transactions.length ? (
                        <small>
                          {row.transactions.map((item) => `${item.type}: ${quantity(item.quantity)}${item.party ? ` (${item.party})` : ''}`).join(' · ')}
                        </small>
                      ) : '-'}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </section>

        <section className="store-card-section">
          <div className="section-title compact">
            <div>
              <h3>Transaction History</h3>
              <span>All stock in and stock out events</span>
            </div>
          </div>
          <div className="table-scroll store-card-transaction-table">
            <table className="vl-table pharmacy-table">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Type</th>
                  <th>Quantity</th>
                  <th>Reference</th>
                  <th>Party / Detail</th>
                </tr>
              </thead>
              <tbody>
                {[...ledger.transactions].reverse().map((row, index) => (
                  <tr key={`${row.date}-${row.type}-${index}`}>
                    <td>{formatDate(row.date)}</td>
                    <td><span className={`vl-pill ${row.type === 'Stock In' ? 'success' : 'warning'}`}>{row.type}</span></td>
                    <td>{quantity(row.quantity)} {row.unit}</td>
                    <td>{row.reference}</td>
                    <td><strong>{row.party || '-'}</strong><small>{row.detail}</small></td>
                  </tr>
                ))}
                {ledger.transactions.length === 0 && (
                  <tr><td colSpan="5" className="empty-state">No transactions recorded for this drug.</td></tr>
                )}
              </tbody>
            </table>
          </div>
        </section>

        <div className="store-card-footer">
          <button type="button" className="secondary-btn" onClick={() => window.print()}>Print Store Card</button>
          <button type="button" className="secondary-btn" onClick={onReceiveStock}>Receive Stock</button>
          <button type="button" onClick={onDispense}>Dispense ARVs</button>
        </div>
      </section>
    </div>
  );
}
