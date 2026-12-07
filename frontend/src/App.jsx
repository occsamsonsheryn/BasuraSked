
import { useState, useEffect } from 'react'
import { api } from './api.js'


export default function App() {
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [showPassword, setShowPassword] = useState(false)
  const [user, setUser] = useState(null)
  const [zones, setZones] = useState([])
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')
  const [showZoneForm, setShowZoneForm] = useState(false)
  const [editingZone, setEditingZone] = useState(null)
  const [zoneName, setZoneName] = useState('')
  const [zoneDescription, setZoneDescription] = useState('')
  const [zoneError, setZoneError] = useState('')
  const [zoneMessage, setZoneMessage] = useState('')
  const [savingZone, setSavingZone] = useState(false)
  const [authChecking, setAuthChecking] = useState(true)
  const [schedules, setSchedules] = useState([])
  const [reports, setReports] = useState([])
  const [crewMembers, setCrewMembers] = useState([])
  const [updatingReport, setUpdatingReport] = useState(null)
  const [reportActionError, setReportActionError] = useState('')
  const [reportActionMessage, setReportActionMessage] = useState('')
  const [dataLoading, setDataLoading] = useState(false)
  const [dataError, setDataError] = useState('')
  const [reportDate, setReportDate] = useState('')
  const [reportMessage, setReportMessage] = useState('')
  const [reportError, setReportError] = useState('')
  const [submittingReport, setSubmittingReport] = useState(false)
  const [updatingSchedule, setUpdatingSchedule] = useState(null)
  const [scheduleMessage, setScheduleMessage] = useState('')
  const [scheduleError, setScheduleError] = useState('')
  const [showScheduleForm, setShowScheduleForm] = useState(false)
  const [editingSchedule, setEditingSchedule] = useState(null)
  const [scheduleZoneId, setScheduleZoneId] = useState('')
  const [scheduleGarbageType, setScheduleGarbageType] = useState('')
  const [scheduleCollectionDay, setScheduleCollectionDay] = useState('')
  const [savingSchedule, setSavingSchedule] = useState(false)
  async function refreshReports() {
    const response = await api.get('reports.php')
    setReports(Array.isArray(response.data) ? response.data : [])
  }

  async function assignReport(reportId, crewId) {
    try {
      setUpdatingReport(reportId)
      setReportActionError('')
      setReportActionMessage('')

      if (!crewId) {
        throw new Error('Please select a collection crew member.')
      }

      await api.put(`reports.php?id=${reportId}`, {
        assigned_crew_id: Number(crewId),
      })

      setReportActionMessage(`Report #${reportId} assigned successfully.`)
      await refreshReports()
    } catch (err) {
      setReportActionError(err.message)
    } finally {
      setUpdatingReport(null)
    }
  }

  async function updateReportStatus(reportId, newStatus) {
    const actionText = newStatus === 'Resolved'
      ? 'mark this report as resolved'
      : 'mark this report as in progress'

    if (!window.confirm(`Are you sure you want to ${actionText}?`)) return

    try {
      setUpdatingReport(reportId)
      setReportActionError('')
      setReportActionMessage('')

      await api.put(`reports.php?id=${reportId}`, { status: newStatus })

      setReportActionMessage(`Report #${reportId} updated to ${newStatus}.`)
      await refreshReports()
    } catch (err) {
      setReportActionError(err.message)
    } finally {
      setUpdatingReport(null)
    }
  }


  useEffect(() => {
    async function checkSession() {
      try {
        const response = await api.get('me.php')
        const loggedInUser = response.data.user

        setUser(loggedInUser)

        if (loggedInUser.role === 'environment_office') {
          const zoneResponse = await api.get('zones.php')
          setZones(zoneResponse.data || [])
        }

        await loadDashboardData(loggedInUser.role)
        
      } catch (err) {
        setUser(null)
        setZones([])
      } finally {
        setAuthChecking(false)
      }
    }

    checkSession()
  }, [])

  
  async function handleLogin(e) {
    e.preventDefault()

    try {
      setLoading(true)
      setError('')

      const response = await api.post('login.php', {
        email,
        password,
      })

      if (!response.success || !response.data?.user) {
        throw new Error('Invalid login response.')
      }

      const loggedInUser = response.data.user

      setUser(loggedInUser)
      setPassword('')

      // Only Environment Office can access zones.php
      if (loggedInUser.role === 'environment_office') {
        const zoneResponse = await api.get('zones.php')
        setZones(zoneResponse.data || [])
      } else {
        setZones([])
      }

      await loadDashboardData(loggedInUser.role)

      } catch (err) {
        setUser(null)
        setZones([])
        setError(err.message)
      } finally {
        setLoading(false)
      }
  }


  async function handleLogout() {
    try {
      await api.post('logout.php', {})
    } catch (err) {
      console.error('Logout error:', err)
    } finally {
      setUser(null)
      setZones([])
      setEmail('')
      setPassword('')
      setError('')
      setShowZoneForm(false)
      setEditingZone(null)
    }
  }



async function refreshZones() {
  const response = await api.get('zones.php')
  setZones(response.data || [])
}

async function loadDashboardData(role) {
  try {
    setDataLoading(true)
    setDataError('')

    // Load schedules for all roles
    const scheduleResponse = await api.get('schedules.php')
    setSchedules(scheduleResponse.data?.schedules || [])

    // Each role receives only the reports permitted by the PHP API.
    const reportResponse = await api.get('reports.php')
    setReports(Array.isArray(reportResponse.data) ? reportResponse.data : [])

    if (role === 'environment_office') {
      const crewResponse = await api.get('crew.php')
      setCrewMembers(Array.isArray(crewResponse.data) ? crewResponse.data : [])
    } else {
      setCrewMembers([])
    }

  } catch (err) {
    setDataError(err.message)
  } finally {
    setDataLoading(false)
  }
}


async function handleSubmitReport(e) {
  e.preventDefault()

  try {
    setSubmittingReport(true)
    setReportError('')
    setReportMessage('')

    if (!reportDate) {
      throw new Error('Please select the missed pickup date.')
    }

    await api.post('reports.php', {
      report_date: reportDate,
    })

    setReportMessage('Missed pickup report submitted successfully!')
    setReportDate('')

    // Refresh the resident's reports
    const response = await api.get('reports.php')
    setReports(
      Array.isArray(response.data) ? response.data : []
    )

  } catch (err) {
    setReportError(err.message)
  } finally {
    setSubmittingReport(false)
  }
}

async function handleUpdateSchedule(scheduleId, newStatus) {
  try {
    setUpdatingSchedule(scheduleId)
    setScheduleError('')
    setScheduleMessage('')

    await api.put(`schedules.php?id=${scheduleId}`, {
      collection_status: newStatus,
    })

    setScheduleMessage('Collection status updated successfully!')

    await loadDashboardData(user.role)
  } catch (err) {
    setScheduleError(err.message)
  } finally {
    setUpdatingSchedule(null)
  }
}

function openAddSchedule() {
  setEditingSchedule(null)
  setScheduleZoneId('')
  setScheduleGarbageType('')
  setScheduleCollectionDay('')
  setScheduleError('')
  setScheduleMessage('')
  setShowScheduleForm(true)
}

function openEditSchedule(schedule) {
  setEditingSchedule(schedule)
  setScheduleZoneId(String(schedule.zone_id))
  setScheduleGarbageType(schedule.garbage_type)
  setScheduleCollectionDay(schedule.collection_day)
  setScheduleError('')
  setScheduleMessage('')
  setShowScheduleForm(true)
}

async function handleSaveSchedule(e) {
  e.preventDefault()

  try {
    setSavingSchedule(true)
    setScheduleError('')
    setScheduleMessage('')

    const payload = {
      zone_id: Number(scheduleZoneId),
      garbage_type: scheduleGarbageType,
      collection_day: scheduleCollectionDay,
    }

    if (!scheduleZoneId || !scheduleGarbageType || !scheduleCollectionDay) {
      throw new Error('Please complete all schedule fields.')
    }

    if (editingSchedule) {
      await api.put(
        `schedules.php?id=${editingSchedule.id}`,
        payload
      )
      setScheduleMessage('Collection schedule updated successfully!')
    } else {
      await api.post('schedules.php', payload)
      setScheduleMessage('Collection schedule added successfully!')
    }

    setShowScheduleForm(false)
    setEditingSchedule(null)

    await loadDashboardData(user.role)
  } catch (err) {
    setScheduleError(err.message)
  } finally {
    setSavingSchedule(false)
  }
}

async function handleDeleteSchedule(scheduleId) {
  const confirmed = window.confirm(
    'Are you sure you want to delete this collection schedule?'
  )

  if (!confirmed) return

  try {
    setScheduleError('')
    setScheduleMessage('')

    await api.del(`schedules.php?id=${scheduleId}`)

    setScheduleMessage('Collection schedule deleted successfully!')

    await loadDashboardData(user.role)
  } catch (err) {
    setScheduleError(err.message)
  }
}


function openAddZone() {
  setEditingZone(null)
  setZoneName('')
  setZoneDescription('')
  setZoneError('')
  setZoneMessage('')
  setShowZoneForm(true)
}

function openEditZone(zone) {
  setEditingZone(zone)
  setZoneName(zone.name)
  setZoneDescription(zone.description || '')
  setZoneError('')
  setZoneMessage('')
  setShowZoneForm(true)
}

async function handleSaveZone(e) {
  e.preventDefault()

  try {
    setSavingZone(true)
    setZoneError('')
    setZoneMessage('')

    const payload = {
      name: zoneName.trim(),
      description: zoneDescription.trim(),
    }

    if (!payload.name) {
      throw new Error('Zone name is required.')
    }

    if (editingZone) {
      await api.put(
        `zones.php?id=${editingZone.id}`,
        payload
      )
      setZoneMessage('Zone updated successfully!')
    } else {
      await api.post('zones.php', payload)
      setZoneMessage('Zone added successfully!')
    }

    await refreshZones()

    setShowZoneForm(false)
    setEditingZone(null)
    setZoneName('')
    setZoneDescription('')

  } catch (err) {
    setZoneError(err.message)
  } finally {
    setSavingZone(false)
  }
}

async function handleDeleteZone(zone) {
  const confirmed = window.confirm(
    `Are you sure you want to delete ${zone.name}? Related schedules and reports may also be deleted.`
  )

  if (!confirmed) return

  try {
    setZoneError('')
    setZoneMessage('')

    await api.del(`zones.php?id=${zone.id}`)
    await refreshZones()

    setZoneMessage('Zone deleted successfully!')

  } catch (err) {
    setZoneError(err.message)
  }
}

if (authChecking) {
  return (
    <div className="login-page">
      <h2>Checking your session...</h2>
      <p>Please wait.</p>
    </div>
  )
}

  if (!user) {
    return (
      <main className="login-page">
        <div className="login-brand">
          <span className="brand-symbol">♻</span>
          <span>BasuraSked</span>
        </div>

        <section className="login-wrapper">
          <div className="login-intro">
            <span className="section-tag">SMART WASTE MANAGEMENT</span>
            <h1>A cleaner community starts with better management.</h1>
            <p>
              Monitor garbage collection, manage community zones,
              and help keep your surroundings clean.
            </p>
          </div>

          <div className="login-card">
            <div className="login-icon">♻</div>
            <h2>Welcome back!</h2>
            <p className="muted">Sign in to your BasuraSked account.</p>

            <form onSubmit={handleLogin}>
              <label>Email Address</label>
              <input
                type="email"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                placeholder="Enter your email"
                required
              />

              
              <label>Password</label>

              <div className="password-input-wrapper">
                <input
                  type={showPassword ? "text" : "password"}
                  value={password}
                  onChange={(e) => setPassword(e.target.value)}
                  placeholder="Enter your password"
                  required
                />

                <button
                  type="button"
                  className="password-toggle"
                  onClick={() => setShowPassword(!showPassword)}
                >
                  {showPassword ? "Hide" : "Show"}
                </button>
              </div>


              {error && <div className="error-message">{error}</div>}

              <button className="primary-button" disabled={loading}>
                {loading ? 'Signing in...' : 'Sign In →'}
              </button>

              
            
            <div className="demo-accounts">
              <h4>🔑 Demo Accounts</h4>
              <p>Click an account to automatically fill in the login details.</p>

              <button
                type="button"
                className="demo-account"
                onClick={() => {
                  setEmail('resident.z1@example.com')
                  setPassword('password')
                  setError('')
                }}
              >
                <strong>Resident</strong>
                <span>Email: resident.z1@example.com</span>
                <span>Password: password</span>
              </button>

              <button
                type="button"
                className="demo-account"
                onClick={() => {
                  setEmail('crew.z1@example.com')
                  setPassword('password')
                  setError('')
                }}
              >
                <strong>Collection Crew</strong>
                <span>Email: crew.z1@example.com</span>
                <span>Password: password</span>
              </button>

              <button
                type="button"
                className="demo-account"
                onClick={() => {
                  setEmail('env.office@example.com')
                  setPassword('password')
                  setError('')
                }}
              >
                <strong>Environment Office</strong>
                <span>Email: env.office@example.com</span>
                <span>Password: password</span>
              </button>
            </div>


            </form>

            <div className="login-footer">
              <span>♻</span> BasuraSked Waste Management System
            </div>
          </div>
        </section>
      </main>
    )
  }

  return (
    <div className="dashboard-layout">
      <aside className="sidebar">
        <div className="sidebar-brand">
          <span className="brand-symbol">♻</span>
          <span>BasuraSked</span>
        </div>

        <div className="sidebar-label">MAIN MENU</div>

        <nav className="sidebar-nav">
          <a className="nav-link active" href="#overview">
            <span>▦</span> Overview
          </a>

          {user.role === 'environment_office' && (
            <a className="nav-link" href="#zones">
              <span>⌖</span> Collection Zones
            </a>
          )}

          <a className="nav-link" href="#schedules">
            <span>♻</span> Collection Schedules
          </a>

          {(user.role === 'resident' || user.role === 'environment_office' || user.role === 'collection_crew') && (
            <a className="nav-link" href="#reports">
              <span>▤</span> Missed Pickup Reports
            </a>
          )}

          {user.role === 'resident' && (
            <a className="nav-link" href="#submit-report">
              <span>＋</span> Submit Report
            </a>
          )}

          <a className="nav-link" href="#account">
            <span>♙</span> My Account
          </a>
        </nav>

        <div className="sidebar-bottom">
          <div className="sidebar-profile">
            <div className="avatar">
              {user.full_name?.charAt(0) || 'U'}
            </div>
            <div>
              <strong>{user.full_name}</strong>
              <small>{user.role}</small>
            </div>
          </div>

          <button
            className="logout-button"
            onClick={handleLogout}
          >
            ↪ Sign Out
          </button>
        </div>
      </aside>

      <main className="dashboard-main">
        <header className="topbar">
          <div>
            <span className="breadcrumb">Pages / Overview</span>
            <h2>Dashboard</h2>
          </div>

          <div className="topbar-right">
            <span className="online-indicator">
              <span></span> System Online
            </span>
            <div className="topbar-avatar">
              {user.full_name?.charAt(0) || 'U'}
            </div>
          </div>
        </header>

        <div className="dashboard-content">
          <section className="welcome-banner" id="overview">
            <div>
              <span className="banner-tag">
                {user.role === 'environment_office'
                  ? 'ENVIRONMENT OFFICE'
                  : user.role === 'collection_crew'
                    ? 'COLLECTION CREW'
                    : 'RESIDENT'}
              </span>
              <h1>Welcome back, {user.full_name}!</h1>
              <p>
                {user.role === 'environment_office'
                  ? "Here's an overview of your community's waste management zones."
                  : user.role === 'collection_crew'
                    ? "View your assigned collection schedules and update collection progress."
                    : "View your collection schedules and monitor your missed pickup reports."}
              </p>
            </div>
            <div className="banner-art">♻</div>
          </section>

          <section className="stats-grid">

            <div className="stat-card">
              <div className="stat-icon green-icon">⌖</div>
              <div>
                <p>
                  {user.role === 'environment_office'
                    ? 'Total Collection Zones'
                    : 'Assigned Collection Schedules'}
                </p>
                <h2>
                  {user.role === 'environment_office'
                    ? zones.length
                    : schedules.length}
                </h2>
                <small>Registered in database</small>
              </div>
            </div>

            <div className="stat-card">
              <div className="stat-icon blue-icon">♙</div>
              <div>
                <p>
                  {user.role === 'resident'
                    ? 'My Reports'
                    : user.role === 'collection_crew'
                      ? 'Completed Collections'
                      : 'Missed Pickup Reports'}
                </p>
                <h2>
                  {user.role === 'resident'
                    ? reports.length
                    : user.role === 'collection_crew'
                      ? schedules.filter(
                          (schedule) => schedule.collection_status === 'Completed'
                        ).length
                      : reports.length}
                </h2>
                <small>Based on available records</small>
              </div>
            </div>

            <div className="stat-card">
              <div className="stat-icon orange-icon">✓</div>
              <div>
                <p>System Status</p>
                <h2>Active</h2>
                <small>Connected to PHP API</small>
              </div>
            </div>

          </section>

          {user.role === 'environment_office' && (
          <section className="zones-section" id="zones">
            <div className="section-heading">
              <div>
                <span className="section-tag">ZONE MANAGEMENT</span>
                <h2>Collection Zones</h2>
                <p>Manage and monitor registered collection areas.</p>
              </div>

              <span className="zone-count">
                {zones.length} Zones
              </span>
            </div>


            {user.role === 'environment_office' && (
              <div className="zone-actions">
                <button
                  className="add-zone-button"
                  onClick={openAddZone}
                >
                  + Add New Zone
                </button>
              </div>
            )}

            {zoneMessage && (
              <div className="zone-success">{zoneMessage}</div>
            )}

            {zoneError && (
              <div className="zone-error">{zoneError}</div>
            )}

            {showZoneForm && (
              <form className="zone-form" onSubmit={handleSaveZone}>
                <h3>{editingZone ? 'Edit Collection Zone' : 'Add New Collection Zone'}</h3>

                <label>Zone Name</label>
                <input
                  type="text"
                  value={zoneName}
                  onChange={(e) => setZoneName(e.target.value)}
                  placeholder="Example: Zone 4 - Bulua"
                  maxLength={100}
                  required
                />

                <label>Description</label>
                <textarea
                  value={zoneDescription}
                  onChange={(e) => setZoneDescription(e.target.value)}
                  placeholder="Enter zone description..."
                  rows="3"
                />

                <div className="zone-form-actions">
                  <button
                    type="submit"
                    className="add-zone-button"
                    disabled={savingZone}
                  >
                    {savingZone
                      ? 'Saving...'
                      : editingZone
                        ? 'Update Zone'
                        : 'Save Zone'}
                  </button>

                  <button
                    type="button"
                    className="cancel-zone-button"
                    onClick={() => setShowZoneForm(false)}
                  >
                    Cancel
                  </button>
                </div>
              </form>
            )}


            {zones.length === 0 ? (
              <div className="empty-state">
                No collection zones found in the database.
              </div>
            ) : (
              <div className="zones-grid">
                {zones.map((zone) => (
                  <article className="zone-card" key={zone.id}>
                    <div className="zone-card-top">
                      <div className="zone-icon">⌖</div>
                      <span className="zone-status">Registered</span>
                    </div>

                    <span className="zone-number">
                      ZONE {String(zone.id).padStart(2, '0')}
                    </span>

                    <h3>{zone.name}</h3>
                    <p>{zone.description || 'No description available.'}</p>

                    
                    <div className="zone-card-footer">
                      <span>Collection Area</span>

                      {user.role === 'environment_office' && (
                        <div className="zone-buttons">
                          <button
                            className="edit-zone-button"
                            onClick={() => openEditZone(zone)}
                          >
                            Edit
                          </button>

                          <button
                            className="delete-zone-button"
                            onClick={() => handleDeleteZone(zone)}
                          >
                            Delete
                          </button>
                        </div>
                      )}
                    </div>

                  </article>
                ))}
              </div>
            )}
            </section>
          )}

          
          <section className="zones-section" id="schedules">
            <div className="section-heading">
              <div>
                <span className="section-tag">WASTE COLLECTION</span>
                <h2>Collection Schedules</h2>
                <p>
                  {user.role === 'resident'
                    ? 'Check the collection schedules for your zone.'
                    : user.role === 'collection_crew'
                      ? 'View your assigned collection schedules.'
                      : 'View collection schedules across all zones.'}
                </p>
              </div>

              <div className="schedule-heading-actions">
                {user.role === 'environment_office' && (
                  <button
                    className="primary-button"
                    onClick={openAddSchedule}
                  >
                    + Add Schedule
                  </button>
                )}

                <span className="zone-count">
                  {schedules.length} Schedules
                </span>
              </div>
            </div>

            {dataLoading && (
              <div className="empty-state">Loading schedules...</div>
            )}

            {dataError && (
              <div className="zone-error">{dataError}</div>
            )}

            {scheduleError && (
              <div className="zone-error">{scheduleError}</div>
            )}

            {scheduleMessage && (
              <div className="zone-success">{scheduleMessage}</div>
            )}

            {user.role === 'environment_office' && showScheduleForm && (
              <form className="zone-form" onSubmit={handleSaveSchedule}>
                <h3>
                  {editingSchedule ? 'Edit Collection Schedule' : 'Add Collection Schedule'}
                </h3>

                <label>Collection Zone</label>
                <select
                  value={scheduleZoneId}
                  onChange={(e) => setScheduleZoneId(e.target.value)}
                  required
                >
                  <option value="">Select Zone</option>
                  {zones.map((zone) => (
                    <option key={zone.id} value={zone.id}>
                      {zone.name}
                    </option>
                  ))}
                </select>

                <label>Garbage Type</label>
                <select
                  value={scheduleGarbageType}
                  onChange={(e) => setScheduleGarbageType(e.target.value)}
                  required
                >
                  <option value="">Select Garbage Type</option>
                  <option value="Biodegradable">Biodegradable</option>
                  <option value="Non-Biodegradable">Non-Biodegradable</option>
                  <option value="Recyclable">Recyclable</option>
                  <option value="Residual">Residual</option>
                </select>

                <label>Collection Day</label>
                <select
                  value={scheduleCollectionDay}
                  onChange={(e) => setScheduleCollectionDay(e.target.value)}
                  required
                >
                  <option value="">Select Collection Day</option>
                  <option value="Monday">Monday</option>
                  <option value="Tuesday">Tuesday</option>
                  <option value="Wednesday">Wednesday</option>
                  <option value="Thursday">Thursday</option>
                  <option value="Friday">Friday</option>
                  <option value="Saturday">Saturday</option>
                  <option value="Sunday">Sunday</option>
                </select>

                <div className="form-actions">
                  <button type="submit" className="primary-button" disabled={savingSchedule}>
                    {savingSchedule ? 'Saving...' : editingSchedule ? 'Update Schedule' : 'Add Schedule'}
                  </button>

                  <button
                    type="button"
                    className="secondary-button"
                    onClick={() => {
                      setShowScheduleForm(false)
                      setEditingSchedule(null)
                    }}
                  >
                    Cancel
                  </button>
                </div>
              </form>
            )}

            {!dataLoading && schedules.length === 0 ? (
              <div className="empty-state">
                No collection schedules found.
              </div>
            ) : (
              <div className="zones-grid">
                {schedules.map((schedule) => (
                  <article className="zone-card" key={schedule.id}>
                    <div className="zone-card-top">
                      <div className="zone-icon">♻</div>
                      <span className="zone-status">
                        {schedule.collection_status}
                      </span>
                    </div>

                    <span className="zone-number">
                      SCHEDULE #{schedule.id}
                    </span>

                    <h3>{schedule.garbage_type}</h3>
                    <p>Collection Day: {schedule.collection_day}</p>
                    <p>Zone ID: {schedule.zone_id}</p>

                    {user.role === 'collection_crew' && (
                      <div className="schedule-update">
                        <label>Update Collection Status</label>
                        <select
                          value={schedule.collection_status}
                          disabled={updatingSchedule === schedule.id}
                          onChange={(e) =>
                            handleUpdateSchedule(schedule.id, e.target.value)
                          }
                        >
                          <option value="Pending">Pending</option>
                          <option value="In Progress">In Progress</option>
                          <option value="Completed">Completed</option>
                        </select>
                      </div>
                    )}

                    <div className="zone-card-footer">
                      <span>Collection Schedule</span>
                    </div>

                    {user.role === 'environment_office' && (
                      <div className="schedule-actions">
                        <button
                          className="edit-button"
                          onClick={() => openEditSchedule(schedule)}
                        >
                          Edit
                        </button>

                        <button
                          className="delete-button"
                          onClick={() => handleDeleteSchedule(schedule.id)}
                        >
                          Delete
                        </button>
                      </div>
                    )}
                  </article>
                ))}
              </div>
            )}
          </section>


          {(user.role === 'resident' || user.role === 'environment_office' || user.role === 'collection_crew') && (
            <section className="zones-section" id="reports">
              <div className="section-heading">
                <div>
                  <span className="section-tag">REPORT MANAGEMENT</span>
                  <h2>Missed Pickup Reports</h2>
                  <p>
                    {user.role === 'resident'
                      ? 'Monitor the status of your submitted reports.'
                      : user.role === 'collection_crew'
                        ? 'View and update missed pickup reports assigned to you.'
                        : 'Review resident reports and assign them to the correct collection crew.'}
                  </p>
                </div>
                <span className="zone-count">{reports.length} Reports</span>
              </div>

              {reportActionError && <div className="zone-error">{reportActionError}</div>}
              {reportActionMessage && <div className="zone-success">{reportActionMessage}</div>}
              {dataLoading && <div className="empty-state">Loading reports...</div>}

              {!dataLoading && reports.length === 0 ? (
                <div className="empty-state">
                  {user.role === 'collection_crew'
                    ? 'No reports are currently assigned to you.'
                    : 'No missed pickup reports found.'}
                </div>
              ) : (
                <div className="zones-grid">
                  {reports.map((report) => (
                    <article className="zone-card" key={report.id}>
                      <div className="zone-card-top">
                        <div className="zone-icon">!</div>
                        <span className="zone-status">{report.status}</span>
                      </div>

                      <span className="zone-number">REPORT #{report.id}</span>
                      <h3>Missed Pickup</h3>
                      <p>Report Date: {report.report_date}</p>
                      <p>Zone: {report.zone_name || `Zone ${report.zone_id}`}</p>

                      {user.role !== 'resident' && (
                        <p>Resident: {report.resident_name || 'Resident'}</p>
                      )}

                      {user.role === 'environment_office' && (
                        <>
                          <p>Assigned Crew: {report.assigned_crew_name || 'Not yet assigned'}</p>
                          {report.status !== 'Resolved' && (
                            <div className="schedule-update">
                              <label htmlFor={`crew-${report.id}`}>Assign Collection Crew</label>
                              <select
                                id={`crew-${report.id}`}
                                defaultValue={report.assigned_crew_id || ''}
                                disabled={updatingReport === report.id}
                                onChange={(e) => assignReport(report.id, e.target.value)}
                              >
                                <option value="">Select crew member</option>
                                {crewMembers
                                  .filter((crew) => Number(crew.zone_id) === Number(report.zone_id))
                                  .map((crew) => (
                                    <option key={crew.id} value={crew.id}>
                                      {crew.full_name}
                                    </option>
                                  ))}
                              </select>
                            </div>
                          )}
                        </>
                      )}

                      {user.role === 'collection_crew' && report.status !== 'Resolved' && (
                        <div className="schedule-update">
                          <label>Update Report Status</label>
                          <select
                            value={report.status}
                            disabled={updatingReport === report.id}
                            onChange={(e) => updateReportStatus(report.id, e.target.value)}
                          >
                            <option value="Assigned">Assigned</option>
                            <option value="In Progress">In Progress</option>
                            {report.status === 'In Progress' && (
                              <option value="Resolved">Resolved</option>
                            )}
                          </select>
                        </div>
                      )}

                      <div className="zone-card-footer">
                        <span>Report Status</span>
                        {user.role === 'environment_office' && report.status === 'Open' && (
                          <span>Awaiting assignment</span>
                        )}
                      </div>
                    </article>
                  ))}
                </div>
              )}
            </section>
          )}


          {user.role === 'resident' && (
            <section className="zones-section" id="submit-report">
              <div className="section-heading">
                <div>
                  <span className="section-tag">RESIDENT SERVICES</span>
                  <h2>Submit Missed Pickup Report</h2>
                  <p>Report a garbage collection that was missed in your zone.</p>
                </div>
              </div>

              <form className="zone-form" onSubmit={handleSubmitReport}>
                <label>Missed Pickup Date</label>

                <input
                  type="date"
                  value={reportDate}
                  onChange={(e) => setReportDate(e.target.value)}
                  max={new Date().toISOString().split('T')[0]}
                  required
                />

                {reportError && (
                  <div className="zone-error">{reportError}</div>
                )}

                {reportMessage && (
                  <div className="zone-success">{reportMessage}</div>
                )}

                <div className="zone-form-actions">
                  <button
                    type="submit"
                    className="add-zone-button"
                    disabled={submittingReport}
                  >
                    {submittingReport
                      ? 'Submitting...'
                      : 'Submit Report'}
                  </button>
                </div>
              </form>
            </section>
          )}

          
          <section className="account-section" id="account">
            <div>
              <span className="section-tag">PROFILE</span>
              <h2>Account Information</h2>
            </div>

            <div className="account-details">
              <div>
                <small>Full Name</small>
                <strong>{user.full_name}</strong>
              </div>
              <div>
                <small>Email Address</small>
                <strong>{user.email}</strong>
              </div>
              <div>
                <small>User Role</small>
                <strong>{user.role}</strong>
              </div>
            </div>
          </section>

          <footer className="dashboard-footer">
            <span>© 2026 BasuraSked</span>
            <span>IT304 BSIT-3D | Waste Management System</span>
          </footer>
        </div>
      </main>
    </div>
  )
}
