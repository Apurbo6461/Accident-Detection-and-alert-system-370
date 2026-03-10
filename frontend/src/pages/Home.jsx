import { Link } from 'react-router-dom';
import './Home.css';

export default function Home() {
    return (
        <div className="home-container immersive">
            <section className="hero full-screen">
                <div className="hero-overlay pulse"></div>
                <div className="hero-content">
                    <h1 className="main-title">Accident Detection<br />and alert system</h1>
                    <p className="main-subtitle">Saving lives though intelligent real-time monitoring, automated hospital alerts, and precise emergency dispatch.</p>

                    <div className="cta-vertical-group">
                        <Link to="/login?role=Admin" className="cta-pill">Admin login</Link>
                        <Link to="/login?role=Doctor" className="cta-pill">Doctor login</Link>
                        <Link to="/login?role=User" className="cta-pill">User login</Link>
                    </div>

                    <div className="home-footer">
                        <p>Need an account? <Link to="/register" className="register-link">Register Now</Link></p>
                    </div>
                </div>
            </section>
        </div>
    );
}
